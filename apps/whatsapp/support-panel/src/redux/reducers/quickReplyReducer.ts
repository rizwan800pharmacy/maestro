import * as constants from '../constants/quickReplyConstants';
import { QuickReplyState } from '../types';

const initialState: QuickReplyState = {
  quickReplies: [],
  loading: false,
  error: null,
};

export default function quickReplyReducer(state = initialState, action: any): QuickReplyState {
  switch (action.type) {
    case constants.FETCH_QUICK_REPLIES_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_QUICK_REPLIES_SUCCESS:
      return {
        ...state,
        loading: false,
        quickReplies: action.payload,
        error: null,
      };

    case constants.FETCH_QUICK_REPLIES_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    default:
      return state;
  }
}