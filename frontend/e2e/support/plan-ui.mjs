// Page helpers for the Plan Builder and plan pages (T-036). English UI (see env.mjs UI_LANG).
import { expect } from '@playwright/test'

/** The builder's own status line (the order pool's count is a status region too, and a hidden one may be empty). */
export const statusLine = (page) => page.locator('p[role=status]:not([data-testid])').filter({ hasText: /\S/ }).first()
export const tripCards = (page) => page.getByTestId('trip-card')
export const waitingCard = (page, code) => page.getByTestId('waiting-request').filter({ hasText: code })
export const submitButton = (page) => page.getByRole('button', { name: /Submit for approval|Submitting/ })

const field = (trip, label) => trip.locator('label').filter({ hasText: new RegExp(`^${label}`) })

/** Pick vehicle and driver and set the departure on one trip card of the builder. */
export async function setupTrip(trip, { vehicleId, driverId, depart }) {
  if (vehicleId) await field(trip, 'Vehicle').locator('select').selectOption(vehicleId)
  if (driverId) await field(trip, 'Driver').locator('select').selectOption(driverId)
  if (depart) await field(trip, 'Depart').locator('input').fill(depart)
}

export const chooseVehicle = (trip, vehicleId) => field(trip, 'Vehicle').locator('select').selectOption(vehicleId)

/**
 * Drag a waiting request card onto a trip card (the whole card is the drop target) with real mouse events.
 * locator.dragTo loses the first HTML5 drag when the page scrolls, so the viewport is tall and the mouse is moved
 * in steps; the card and target are measured right before the drag because the layout shifts after a drop.
 */
export async function dragToTrip(page, card, trip) {
  const target = trip.getByTestId('trip-capacity')
  await card.scrollIntoViewIfNeeded()
  const a = await card.boundingBox()
  const b = await target.boundingBox()
  await page.mouse.move(a.x + 20, a.y + 15)
  await page.mouse.down()
  await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 12 })
  await page.mouse.up()
}

/** Drag a request (waiting card or list row) onto a vehicle of the canvas: always near the top, unlike the trip cards below it. */
export async function dragToVehicle(page, card, vehicle) {
  const a = await card.boundingBox()
  const b = await vehicle.boundingBox()
  await page.mouse.move(a.x + a.width / 2, a.y + 20)
  await page.mouse.down()
  await page.mouse.move(b.x + b.width / 2, b.y + 20, { steps: 12 })
  await page.mouse.up()
}

/** "Load onto…" select on a waiting card (keyboard / touch alternative to dragging). */
export const loadViaSelect = (card, tripLabel) => card.getByRole('combobox', { name: /^Load .* onto a trip$/ }).selectOption({ label: tripLabel })

/**
 * Save the draft in the builder and wait until the server answered: the Save button is disabled again
 * (nothing unsaved). The "Draft saved" notice is not used: after the first save the page remounts on
 * the new /edit URL and the notice is gone (known, SPRINT-BACKLOG-S2 §7a).
 */
export async function saveDraft(page) {
  await page.getByRole('button', { name: 'Save draft' }).click()
  await expect(page.getByRole('button', { name: 'Save draft' })).toBeDisabled()
  await expect(page.getByText('Unsaved changes', { exact: true })).toHaveCount(0)
}
