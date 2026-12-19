import { createRoot } from 'react-dom/client'
import { Provider } from 'react-redux'
import { PersistGate } from 'redux-persist/integration/react'
import store, { persistor } from './redux/store'
import App from './App.tsx'
import './index.css'

// A panel that stayed open across a deployment may request an old lazy chunk.
// Reload once to fetch the current entry point; avoid a reload loop on errors.
window.addEventListener('vite:preloadError', (event) => {
  const key = 'maestro-chunk-reload-at';
  const previous = Number(sessionStorage.getItem(key) || 0);
  if (Date.now() - previous > 30000) {
    event.preventDefault();
    sessionStorage.setItem(key, String(Date.now()));
    window.location.reload();
  }
});

createRoot(document.getElementById("root")!).render(
  <Provider store={store}>
    <PersistGate loading={<div>Loading...</div>} persistor={persistor}>
      <App />
    </PersistGate>
  </Provider>
);
