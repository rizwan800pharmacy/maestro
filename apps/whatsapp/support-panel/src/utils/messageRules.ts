import {Message} from '@/redux/types'

export const canSendMessage = (messages: Message[]): boolean => {
  if (import.meta.env.VITE_RENTAL_DEMO === 'true') return true;
    const now = new Date();
    const twentyFourHoursAgo = new Date(now.getTime() - 24 * 60 * 60 * 1000);
    
    // Check and prevent sending if the user has responsed within last 24 hours.
    const customerResponses = messages?.some(m => m?.type === 'received' && new Date(m.created_at) >= twentyFourHoursAgo);

    return customerResponses;
}

export const canSendTemplate = (template_id: string, messages: Message[]): boolean => {
    const now = new Date();
    const twentyFourHoursAgo = new Date(now.getTime() - 24 * 60 * 60 * 1000);
    
    // Check and prevent sending if the user has responsed within last 24 hours.
    const customerResponses = canSendMessage(messages);
    
    // Check and prevent sending if the same template has been sent within last 24 hours.
    const templateAlreadySent = messages?.some(m =>
      m.isTemplate && String(m.template_id) === String(template_id) &&
      new Date(m.created_at) >= twentyFourHoursAgo
    );

    // console.log('templateAlreadySent', templateAlreadySent);
    if (!customerResponses && templateAlreadySent) {
      return false;
    }
    
    // Allow/Enable sending template
    return true;
}