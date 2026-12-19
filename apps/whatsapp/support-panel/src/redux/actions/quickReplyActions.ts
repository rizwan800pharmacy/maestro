import { Dispatch } from 'redux';
import { adminApi } from '@/services/adminApi';
import * as constants from '../constants/quickReplyConstants';

// Quick Reply interfaces
interface QuickReply {
  id: number;
  title: string;
  content: string;
  department_id?: number;
  created_at: string;
  updated_at: string;
}

// Quick Reply Actions
export const fetchQuickRepliesRequest = () => ({
  type: constants.FETCH_QUICK_REPLIES_REQUEST,
});

export const fetchQuickRepliesSuccess = (quickReplies: QuickReply[]) => ({
  type: constants.FETCH_QUICK_REPLIES_SUCCESS,
  payload: quickReplies,
});

export const fetchQuickRepliesFail = (error: string) => ({
  type: constants.FETCH_QUICK_REPLIES_FAIL,
  payload: error,
});

export const fetchQuickReplies = (department_id?: number) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchQuickRepliesRequest());

    try {
      const response = await adminApi.listQuickReplies(department_id);
      const quickReplies = response.data?.data || response.data || [];
      dispatch(fetchQuickRepliesSuccess(quickReplies));
    } catch (error) {
      dispatch(fetchQuickRepliesFail(
        error instanceof Error ? error.message : 'Failed to fetch quick replies'
      ));
    }
  };
};