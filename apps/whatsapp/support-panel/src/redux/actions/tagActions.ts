import { Dispatch } from 'redux';
import { Tag } from '../types';
import * as constants from '../constants/tagConstants';
import { api } from '@/services/http';
import { fetchConversations } from './conversationActions';

// Tag Actions
export const fetchTagsRequest = () => ({
  type: constants.FETCH_TAGS_REQUEST,
});

export const fetchTagsSuccess = (tags: Tag[]) => ({
  type: constants.FETCH_TAGS_SUCCESS,
  payload: tags,
});

export const fetchTagsFail = (error: string) => ({
  type: constants.FETCH_TAGS_FAIL,
  payload: error,
});

export const fetchTags = () => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchTagsRequest());

    try {
      const tags = await api.listTags();
      dispatch(fetchTagsSuccess(tags));
    } catch (error) {
      
      dispatch(fetchTagsFail(
        error instanceof Error ? error.message : 'Failed to fetch tags'
      ));
    }
  };
};

// Attach Tags to Conversation Actions
export const attachTagsRequest = () => ({
  type: constants.ATTACH_TAGS_REQUEST,
});

export const attachTagsSuccess = (conversationId: number, tags: string[]) => ({
  type: constants.ATTACH_TAGS_SUCCESS,
  payload: { conversationId, tags },
});

export const attachTagsFail = (error: string) => ({
  type: constants.ATTACH_TAGS_FAIL,
  payload: error,
});

export const attachTags = (conversationId: number, tags: string[]) => {
   return async (dispatch: Dispatch) => {
     dispatch(attachTagsRequest());

     try {
       const result = await api.attachTags(conversationId, tags);
       

       // Update Redux state immediately with the new tags
       dispatch(attachTagsSuccess(conversationId, tags));

       // Don't fetch conversations immediately to avoid race condition
       // The tags will be visible immediately and persist until the next natural refresh

       return { success: true };
     } catch (error) {
       
       dispatch(attachTagsFail(
         error instanceof Error ? error.message : 'Failed to attach tags'
       ));
       throw error; // Re-throw to allow caller to handle
     }
   };
};
