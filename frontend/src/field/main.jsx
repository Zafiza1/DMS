import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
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
      <FieldApp services={services} />
    </BrowserRouter>
  </StrictMode>,
)
