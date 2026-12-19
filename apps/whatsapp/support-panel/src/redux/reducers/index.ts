import { combineReducers } from 'redux';
import conversationReducer from './conversationReducer';
import messageReducer from './messageReducer';
import filterReducer from './filterReducer';
import uiReducer from './uiReducer';
import agentReducer from './agentReducer';
import customerReducer from './customerReducer';
import templateReducer from './templateReducer';
import departmentReducer from './departmentReducer';
import { tagReducer } from './tagReducer';
import { notificationReducer } from './notificationReducer';
import quickReplyReducer from './quickReplyReducer';

const rootReducer = combineReducers({
  conversations: conversationReducer,
  messages: messageReducer,
  filters: filterReducer,
  ui: uiReducer,
  agents: agentReducer,
  customers: customerReducer,
  templates: templateReducer,
  departments: departmentReducer,
  tags: tagReducer,
  notifications: notificationReducer,
  quickReplies: quickReplyReducer,
});

export type RootState = ReturnType<typeof rootReducer>;

export default rootReducer;
