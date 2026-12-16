import { REPLAY_TIMER_MS } from './constants'

/**
 * Replay triggers (ADR-0006 D3.5/D6.8): on start, `online`, foreground return, a 30 s timer while items are unsent,
 * and the backoff delay after a failure. No Background Sync. `onState` receives `{state, counts}` after each pass.
 */
export function createSyncRunner({ queue, canSend = () => true, onState = () => {}, win = globalThis.window, doc = globalThis.document }) {
  let timer = null
  let retry = null
  let stopped = false

  async function run() {
    if (stopped || !canSend()) return null
    if (retry) clearTimeout(retry)
    retry = null
    const result = await queue.replay()
    onState({ ...result, counts: await queue.counts() })
    if (result.state === 'retry') retry = setTimeout(run, result.delayMs)
    return result
  }
  const onVisible = () => doc?.visibilityState === 'visible' && run()

  return {
    run,
    start() {
      stopped = false
      queue.recover().then(run)
      win?.addEventListener('online', run)
      doc?.addEventListener('visibilitychange', onVisible)
      timer = setInterval(async () => {
        if ((await queue.counts()).pending > 0) run()
      }, REPLAY_TIMER_MS)
    },
    stop() {
      stopped = true
      clearInterval(timer)
      clearTimeout(retry)
      win?.removeEventListener('online', run)
      doc?.removeEventListener('visibilitychange', onVisible)
    },
  }
}
