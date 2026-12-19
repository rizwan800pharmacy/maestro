import { Dispatch } from 'redux';
import { api } from '@/services/http';
import * as constants from '../constants/templateConstants';

// Template interfaces
interface Template {
  id: number;
  name: string;
  language?: string;
  placeholders?: number;
  body?: string;
  header?: string;
  footer?: string;
  buttons?: any[];
}

// Template Actions
export const fetchTemplatesRequest = () => ({
  type: constants.FETCH_TEMPLATES_REQUEST,
});

export const fetchTemplatesSuccess = (templates: Template[]) => ({
  type: constants.FETCH_TEMPLATES_SUCCESS,
  payload: templates,
});

export const fetchTemplatesFail = (error: string) => ({
  type: constants.FETCH_TEMPLATES_FAIL,
  payload: error,
});

export const fetchTemplates = () => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchTemplatesRequest());
    
    try {
      const templates = await api.listTemplates();
      dispatch(fetchTemplatesSuccess(templates));
    } catch (error) {
      dispatch(fetchTemplatesFail(
        error instanceof Error ? error.message : 'Failed to fetch templates'
      ));
    }
  };
};

export const sendTemplateRequest = () => ({
  type: constants.SEND_TEMPLATE_REQUEST,
});

export const sendTemplateSuccess = () => ({
  type: constants.SEND_TEMPLATE_SUCCESS,
});

export const sendTemplateFail = (error: string) => ({
  type: constants.SEND_TEMPLATE_FAIL,
  payload: error,
});

export const sendTemplate = (request: {
  conversation_id?: number;
  to?: string;
  template_id?: number;
  template_name?: string;
  language?: string;
  params?: string[];
}) => {
  return async (dispatch: Dispatch) => {
    dispatch(sendTemplateRequest());
    
    try {
      await api.sendTemplate(request);
      dispatch(sendTemplateSuccess());
    } catch (error) {
      dispatch(sendTemplateFail(
        error instanceof Error ? error.message : 'Failed to send template'
      ));
    }
  };
};
