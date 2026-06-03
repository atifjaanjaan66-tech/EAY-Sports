import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import { Provider } from 'react-redux'
import { store } from './store'
import { Toaster } from 'react-hot-toast'
import Layout from './components/layout/Layout'

createInertiaApp({
  resolve: async name => {
    const pages = import.meta.glob('./pages/**/*.jsx')
    const pageModule = await pages[`./pages/${name}.jsx`]()
    
    // Extract the named export or default export
    const pageComponent = pageModule[name] || Object.values(pageModule).find(v => typeof v === 'function') || pageModule.default
    
    // Wrap with persistent layout
    pageComponent.layout = pageComponent.layout || (c => <Layout children={c} componentName={name} />)
    
    return { default: pageComponent }
  },
  setup({ el, App, props }) {
    createRoot(el).render(
      <Provider store={store}>
        <App {...props} />
        <Toaster position="top-center" />
      </Provider>
    )
  },
  progress: {
    delay: 0,
    color: '#FACC15',
    showSpinner: true,
  },
})
