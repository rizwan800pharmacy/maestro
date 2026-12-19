import { createStore, applyMiddleware, compose } from 'redux';
import { thunk } from 'redux-thunk';
import { persistStore, persistReducer, PersistConfig } from 'redux-persist';
import storage from 'redux-persist/lib/storage'; // localStorage
import rootReducer from './reducers';

declare global {
  interface Window {
    __REDUX_DEVTOOLS_EXTENSION_COMPOSE__?: typeof compose;
    __REDUX_STORE__?: typeof store;
  }
}

// Configure persistence
const persistConfig: PersistConfig<any> = {
  key: 'real-crm-workspace-v2',
  storage,
  whitelist: ['customers'], // Persist contacts only. Conversations must always be fetched fresh per tenant/session.
  blacklist: ['ui', 'messages'], // Don't persist UI state or messages (messages are fetched fresh)
  transforms: [
    // Clean up selectedConversation on rehydration
    {
      in: (inboundState: any, key: string) => {
        if (key === 'conversations' && inboundState) {
          // NEVER restore selectedConversation - always start with null
          return {
            ...inboundState,
            selectedConversation: null,
            selectedConversationData: null
          };
        }
        return inboundState;
      },
      out: (outboundState: any, key: string) => outboundState
    }
  ]
};

const persistedReducer = persistReducer(persistConfig, rootReducer);

const composeEnhancers = 
  (typeof window !== 'undefined' && window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__) || compose;

const store = createStore(
  persistedReducer,
  composeEnhancers(
    applyMiddleware(thunk)
  )
);

// Expose store to window for debugging and polling
if (typeof window !== 'undefined') {
  (window as any).__REDUX_STORE__ = store;
}

export const persistor = persistStore(store);

export type RootState = ReturnType<typeof store.getState>;
export type AppDispatch = typeof store.dispatch;

export default store;
