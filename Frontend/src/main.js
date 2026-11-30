import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

// Bootstrap 5 & Bootstrap Icons (Sesuai Praktikum Vue)
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap-icons/font/bootstrap-icons.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

// Custom styling (Design System Invenio)
import './style.css'

const app = createApp(App)
app.use(router)
app.mount('#app')
