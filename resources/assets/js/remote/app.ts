import { createApp } from 'vue'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { i18n } from '@/i18n'
import 'nouislider/distribute/nouislider.min.css'
import '@/../css/remote.pcss'
import App from './App.vue'

createApp(App).use(i18n).component('Icon', FontAwesomeIcon).mount('#app')
