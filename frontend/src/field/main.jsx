import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import ErrorBoundary from '../components/ErrorBoundary.jsx'
import '../index.css'
import FieldApp from './FieldApp.jsx'
import { FIELD_BASE } from './constants'
import { createServices } from './services'
import { registerFieldWorker } from './register'

const services = createServices()
registerFieldWorker()

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <BrowserRouter basename={FIELD_BASE}>
      <ErrorBoundary homeHref={`${FIELD_BASE.replace(/\/+$/, '')}/`}>
        <FieldApp services={services} />
      </ErrorBoundary>
    </BrowserRouter>
  </StrictMode>,
)
