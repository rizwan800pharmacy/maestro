import { tr } from '@/contexts/LanguageContext';
// Utility to safely convert string|number to number
function toNumber(id: string | number): number {
  if (typeof id === 'number') return id;
  const n = Number(id);
  return isNaN(n) ? Date.now() : n;
}
import React from 'react';
import { Check, CheckCheck, Clock, FileText, Download, Image as ImageIcon, Loader2, Video, File, Eye, Bot } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { 
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/components/ui/tooltip';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useAgent } from '@/hooks/useAgent';
import { useAuth } from '@/contexts/AuthContext';
import { highlightText } from '@/utils/textHighlighting';
import { useMessageStatus } from '@/hooks/useMessageStatus';
import { useMessageReadReceipts } from '@/hooks/useMessageReadReceipts';
import { PinMessageDialog } from '@/components/dialogs/PinMessageDialog';
import { MessageActions } from './MessageActions';
import { AttachmentPreviewModal } from './AttachmentPreviewModal';
import { LinkPreview } from './LinkPreview';

interface MessageBubbleProps {
  message: {
    id: string | number;
    type: 'sent' | 'received' | 'internal' | 'assignment' | 'system' | 'resolve' | 'transfer' | 'initiate';
    message_type?: 'initiate' | 'assignment' | 'resolve' | 'transfer';
    body?: string;
    content?: string;
    timestamp?: string;
    created_at?: string;
    status?: 'sending' | 'sent' | 'delivered' | 'read' | 'failed';
    agent?: string;
    isPinned?: boolean;
    pinnedUntil?: Date;
    pinnedBy?: string;
    pin?: {
      id: number;
      user_id: number;
      message_id: string;
      expires_at: string;
      created_at?: string;
      updated_at?: string;
      user?: {
        id: number;
        name: string;
      };
    }[];
    reactions?: { emoji: string; count: number; users: string[] }[];
    replyTo?: number;
    wamid?: string;
    replyToWamid?: string;
    attachments?: {
      name: string;
      size: number;
      type: string;
      url?: string;
      mediaId?: string;
      caption?: string;
      isTemporary?: boolean;
      uploadFailed?: boolean;
    }[];
    metadata?: {
      department_id?: number;
      assigned_from_id?: string | number;
      assigned_to_id?: string | number;
      [key: string]: any;
    };
  };
  onScrollToReply?: (messageId: number | string) => void;
}

export const MessageBubbleInner = React.memo(({ message, onScrollToReply }: MessageBubbleProps) => {
  const { user } = useAuth();
  const { getAgentById } = useAgent();
  const { pinMessage, messages, selectedConversation, selectedConversationData, messageSearchQuery } = useChatRedux();
  const [showPinDialog, setShowPinDialog] = React.useState(false);
  const [showActions, setShowActions] = React.useState(false);
  const [imageLoadState, setImageLoadState] = React.useState<Record<string, 'loading' | 'loaded' | 'error'>>({});

  // Check if there's already a pinned message in this conversation
  const hasExistingPinnedMessage = React.useMemo(() => {
    if (!selectedConversation || !messages) return false;
    return messages.some(msg => msg.id !== message.id && msg.pin && msg.pin.length > 0);
  }, [messages, selectedConversation, message.id]);

  // Get the existing pinned message details
  const existingPinnedMessage = React.useMemo(() => {
    if (!selectedConversation || !messages) return null;
    const pinnedMsg = messages.find(msg => msg.id !== message.id && msg.pin && msg.pin.length > 0);
    if (pinnedMsg) {
      return {
        content: pinnedMsg.content || '',
        pinnedBy: pinnedMsg.pinnedBy || pinnedMsg.pin[0]?.user?.name || '',
        agent: pinnedMsg.agent || ''
      };
    }
    return null;
  }, [messages, selectedConversation, message.id]);
  const [previewAttachment, setPreviewAttachment] = React.useState<{
    name: string;
    size: number;
    type: string;
    url?: string;
    caption?: string;
  } | null>(null);

  const isOutgoing = message.type === 'sent';
  const isInternal = message.type === 'internal';
  const aiBotMeta = (message.metadata && typeof message.metadata === 'object')
    ? (message.metadata as any).ai_bot
    : null;
  const isAiBotReply = Boolean(isOutgoing && aiBotMeta);

  // Debug logging for pinned messages
  React.useEffect(() => {
    if (message.pin && message.pin.length > 0) {
      
    }
  }, [message.pin, message.id]);
  
  // Auto-update message status for sent messages
  useMessageStatus({
    messageId: toNumber(message.id),
    conversationId: selectedConversation || 0,
    currentStatus: message.status,
    messageType: message.type === 'assignment' ? 'system' : message.type
  });

  // Handle read receipts for received messages
  useMessageReadReceipts({
    messageId: toNumber(message.id),
    conversationId: selectedConversation || 0,
    messageType: message.type === 'assignment' ? 'system' : message.type,
    isVisible: true // In a real app, you'd use Intersection Observer to detect visibility
  });
  

  // Find the message being replied to (WhatsApp ID only)
  const replyToMessage = message.replyToWamid
    ? messages.find(m => m.wamid === message.replyToWamid)
    : null;

  // Assignment message rendering as internal note
  if (message.type === 'assignment') {
    const meta = message.metadata || {};
    const assignedToId = meta.assigned_to_id?.toString();
    const assignedFromId = meta.assigned_from_id?.toString();
    const assignedTo = assignedToId ? getAgentById(assignedToId) : null;
    const assignedFrom = assignedFromId ? getAgentById(assignedFromId) : null;
    const isToCurrentUser = user && assignedToId && user.id?.toString() === assignedToId;
    const dateStr = message.created_at || message.timestamp;
    const formattedTime = dateStr ? new Date(dateStr).toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      hour12: true
    }) : '';
    let text = '';
    if (isToCurrentUser) {
      text = `Conversation assigned to You${assignedFrom ? ' by ' + assignedFrom.name : ''}`;
    } else {
      text = `Conversation assigned to ${assignedTo ? assignedTo.name : 'Agent'}${assignedFrom ? ' by ' + assignedFrom.name : ''}`;
    }
    return (
      <div className="flex justify-center">
        <div className="max-w-md">
          <div className="bg-warning/10 dark:bg-warning/20 border border-warning/20 dark:border-warning/30 rounded-lg px-3 py-2 text-center">
            <div className="flex items-center justify-center gap-2 text-xs text-warning dark:text-warning-light">
              <span>{text}</span>
              <span className="text-muted-foreground dark:text-muted-foreground/70">• {formattedTime}</span>
            </div>
            {message.body && (
              <div className="text-xs text-muted-foreground dark:text-muted-foreground/70 mt-1">{message.body}</div>
            )}
          </div>
        </div>
      </div>
    );
  }

  const getStatusIcon = () => {
    if (!message.status || message.type !== 'sent') return null;
    
    switch (message.status) {
      case 'sending':
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <Clock className="w-3 h-3 text-gray-400 animate-spin" />
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Sending...")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
      case 'sent':
        // 1 TICK - Message sent to WhatsApp servers
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <Check className="w-4 h-4 text-gray-400 transition-all duration-300" />
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Sent")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
      case 'delivered':
        // 2 TICKS GRAY - Message delivered to recipient's device
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <CheckCheck className="w-4 h-4 text-gray-500 transition-all duration-300" />
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Delivered")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
      case 'read':
        // 2 TICKS BLUE - Message read by recipient
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <CheckCheck className="w-4 h-4 text-blue-500 transition-all duration-500" />
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Read")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
      case 'failed':
        // FAILED - Red exclamation mark
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <div className="w-4 h-4 rounded-full bg-red-500 flex items-center justify-center">
                  <span className="text-white text-xs font-bold">!</span>
                </div>
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Failed to send")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
      default:
        return (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger>
                <Clock className="w-3 h-3 text-gray-400 animate-spin" />
              </TooltipTrigger>
              <TooltipContent>
                <p>{tr("Sending...")}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        );
    }
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
  };

  const getFileIcon = (fileType: string) => {
    if (fileType.startsWith('image/')) {
      return <ImageIcon className="w-5 h-5 text-blue-500" />;
    } else if (fileType.startsWith('video/')) {
      return <Video className="w-5 h-5 text-red-500" />;
    } else if (fileType.startsWith('audio/')) {
      return <FileText className="w-5 h-5 text-green-500" />;
    } else if (fileType.includes('pdf')) {
      return <FileText className="w-5 h-5 text-red-600" />;
    } else if (fileType.includes('document') || fileType.includes('word') || fileType.includes('msword')) {
      return <FileText className="w-5 h-5 text-blue-600" />;
    } else if (fileType.includes('spreadsheet') || fileType.includes('excel') || fileType.includes('csv')) {
      return <FileText className="w-5 h-5 text-green-600" />;
    } else if (fileType.includes('presentation') || fileType.includes('powerpoint')) {
      return <FileText className="w-5 h-5 text-orange-600" />;
    } else if (fileType.includes('zip') || fileType.includes('rar') || fileType.includes('archive')) {
      return <File className="w-5 h-5 text-yellow-600" />;
    } else {
      return <FileText className="w-5 h-5 text-gray-500" />;
    }
  };

  const getFileTypeLabel = (fileType: string) => {
    if (fileType.startsWith('image/')) return 'Image';
    if (fileType.startsWith('video/')) return 'Video';
    if (fileType.startsWith('audio/')) return 'Audio';
    if (fileType.includes('pdf')) return 'PDF';
    if (fileType.includes('document') || fileType.includes('word') || fileType.includes('msword')) return 'Document';
    if (fileType.includes('spreadsheet') || fileType.includes('excel') || fileType.includes('csv')) return 'Spreadsheet';
    if (fileType.includes('presentation') || fileType.includes('powerpoint')) return 'Presentation';
    if (fileType.includes('zip') || fileType.includes('rar') || fileType.includes('archive')) return 'Archive';
    return 'File';
  };

  const scrollToMessage = (messageId: number | string ) => {
    // Use the parent callback if provided, otherwise fall back to default behavior
    if (onScrollToReply) {
      onScrollToReply(messageId);
      return;
    }
    
    // Fallback: simple scroll without loading messages
    const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
    if (messageElement) {
      messageElement.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
      });

      // Add highlight effect
      messageElement.classList.add('message-highlight');
      setTimeout(() => {
        messageElement.classList.remove('message-highlight');
      }, 3000);
    }
  };

  // Extract the first URL from message content
  const extractFirstUrl = (content: string): string | null => {
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    const matches = content.match(urlRegex);
    return matches ? matches[0] : null;
  };

  return (
    <>
      <div className={`flex ${isOutgoing || isInternal ? 'justify-end' : 'justify-start'}`}>
        <div 
          className={`max-w-[85%] md:max-w-[70%] ${isOutgoing || isInternal ? 'ml-auto' : 'mr-auto'} relative group`}
          data-message-id={message.id}
        >
          {/* Reply to indicator */}
          {replyToMessage && (
            <div
              className={`mb-2 p-3 rounded-lg border-l-4 border-blue-500 bg-blue-50 dark:bg-blue-950/30 text-sm cursor-pointer hover:bg-blue-100 dark:hover:bg-blue-950/50 transition-colors ${
                isOutgoing || isInternal ? 'mr-0' : 'ml-0'
              }`}
              onClick={() => scrollToMessage((replyToMessage.id))}
            >
              <div className="text-xs font-semibold text-blue-700 dark:text-blue-300 mb-1">
                {tr("Replying to")} {
                  // If agent is replying to customer, show customer name
                  message.type === 'sent' && replyToMessage.type === 'received'
                    ? (replyToMessage.agent || selectedConversationData?.customerName || 'Customer')
                  // If customer is replying to agent, show agent name
                  : message.type === 'received' && (replyToMessage.type === 'sent' || replyToMessage.type === 'internal')
                    ? (replyToMessage.agent || 'Agent')
                  // Fallback: show agent or customer name
                  : replyToMessage.agent || selectedConversationData?.customerName || 'Customer'
                }
              </div>

              {/* Show attachments from replied-to message */}
              {replyToMessage.attachments && replyToMessage.attachments.length > 0 && (
                <div className="flex gap-2 mb-2">
                  {replyToMessage.attachments.slice(0, 3).map((attachment, index) => (
                    <div key={index} className="flex items-center gap-1">
                      {attachment.type.startsWith('image/') ? (
                        <div className="relative">
                          <div className="w-8 h-8 rounded border overflow-hidden bg-muted/20 flex items-center justify-center">
                            {attachment.url ? (
                              <img
                                src={attachment.url}
                                alt={attachment.caption || attachment.name || 'Image'}
                                className="w-full h-full object-cover"
                                onError={(e) => {
                                  (e.target as HTMLElement).style.display = 'none';
                                  const parent = (e.target as HTMLElement).parentElement;
                                  if (parent) {
                                    const fallback = parent.querySelector('.fallback-icon');
                                    if (fallback) (fallback as HTMLElement).style.display = 'flex';
                                  }
                                }}
                              />
                            ) : null}
                            <ImageIcon className="w-3 h-3 text-muted-foreground fallback-icon" style={{ display: attachment.url ? 'none' : 'flex' }} />
                          </div>
                        </div>
                      ) : attachment.type.startsWith('video/') ? (
                        <div className="w-8 h-8 rounded border bg-muted/20 flex items-center justify-center">
                          <Video className="w-3 h-3 text-red-500" />
                        </div>
                      ) : attachment.type.startsWith('audio/') ? (
                        <div className="w-8 h-8 rounded border bg-muted/20 flex items-center justify-center">
                          <FileText className="w-3 h-3 text-green-500" />
                        </div>
                      ) : (
                        <div className="w-8 h-8 rounded border bg-muted/20 flex items-center justify-center">
                          {getFileIcon(attachment.type)}
                        </div>
                      )}
                      <span className="text-xs text-gray-600 truncate max-w-20">
                        {attachment.name || getFileTypeLabel(attachment.type)}
                      </span>
                    </div>
                  ))}
                  {replyToMessage.attachments.length > 3 && (
                    <span className="text-xs text-gray-500">+{replyToMessage.attachments.length - 3} {tr("more")}</span>
                  )}
                </div>
              )}

              {/* Show text content if available */}
              {replyToMessage.content && (
                <div className="text-gray-700 dark:text-gray-300 line-clamp-2">
                  {(() => {
                    const content = typeof replyToMessage.content === 'string'
                      ? replyToMessage.content
                      : typeof replyToMessage.content === 'object'
                        ? JSON.stringify(replyToMessage.content)
                        : String(replyToMessage.content);

                    return messageSearchQuery ? (
                      <span dangerouslySetInnerHTML={{
                        __html: highlightText(content, { searchQuery: messageSearchQuery })
                      }} />
                    ) : (
                      content
                    );
                  })()}
                </div>
              )}

              {/* Show placeholder if no content or attachments */}
              {!replyToMessage.content && (!replyToMessage.attachments || replyToMessage.attachments.length === 0) && (
                <div className="text-gray-500 dark:text-gray-400 italic text-xs">
                  {replyToMessage.type === 'sent' || replyToMessage.type === 'internal' ? 'Agent message' : 'Customer message'}
                </div>
              )}
            </div>
          )}

          {/* Pin indicator */}
          {message.pin && message.pin.length > 0 && (
            <div className="flex items-center gap-1 mb-1 text-xs text-primary">
              <span>📌 Pinned by {message.pinnedBy || message.pin[0]?.user?.name || 'Agent'}</span>
              {message.pin[0]?.expires_at && (
                <span className="text-muted-foreground">
                  • Until {new Date(message.pin[0].expires_at).toLocaleDateString()} {new Date(message.pin[0].expires_at).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true })}
                </span>
              )}
            </div>
          )}
          
          {/* Agent name for internal messages */}
          {isInternal && message.agent && (
            <div className="text-xs text-muted-foreground mb-1 text-right">
              {tr("Internal note by")} {message.agent}
            </div>
          )}
          
          <div
            className={`rounded-2xl px-4 py-3 max-w-sm relative ${
              message.pin && message.pin.length > 0
                ? 'ring-2 ring-primary/30 bg-primary/10 dark:bg-primary/20'
                : ''
            } ${
              isInternal
                ? 'bg-warning/20 dark:bg-warning/10 border border-warning/30 dark:border-warning/20'
                : isOutgoing
                ? 'bg-primary text-primary-foreground shadow-sm'
                : 'bg-background text-foreground border border-border shadow-sm'
            }`}
            onMouseEnter={() => setShowActions(true)}
            onMouseLeave={() => setShowActions(false)}
          >
            {/* Message Actions */}
            {showActions && (
              <MessageActions
                messageId={message.id}
                wamid={message.wamid}
                messageContent={message.content}
                isPinned={message.pin && message.pin.length > 0}
                isOutgoing={isOutgoing}
                onPinClick={() => setShowPinDialog(true)}
              />
            )}

            {/* Message content */}
            <div className="space-y-2">
              {/* Media content first, then text */}
              {message.attachments && message.attachments.length > 0 && (
                <div className="space-y-2">
                  {message.attachments.map((attachment, index) => (
                    <div key={index}>
                      {attachment.type.startsWith('image/') ? (
                        <div className="space-y-2">
                          {(() => {
                            const attachmentKey = `${String(message.id)}-${index}`;
                            const state = imageLoadState[attachmentKey] || (attachment.url ? 'loading' : 'error');
                            const showImage = !!attachment.url && state !== 'error';
                            const showLoading = !!attachment.url && state === 'loading';
                            const showFallback = !attachment.url || state === 'error';

                            return (
                              <>
                          {/* Show upload status */}
                          {(attachment as any).isTemporary && (
                            <div className="flex items-center gap-2 text-xs text-muted-foreground mb-1">
                              <Loader2 className="w-3 h-3 animate-spin" />
                              <span>{tr("Uploading image...")}</span>
                            </div>
                          )}
                          
                          {(attachment as any).uploadFailed && (
                            <div className="flex items-center gap-2 text-xs text-red-500 mb-1">
                              <span>{tr("❌ Upload failed")}</span>
                            </div>
                          )}

                          {showLoading && (
                            <div className="flex items-center gap-2 text-xs text-muted-foreground mb-1">
                              <Loader2 className="w-3 h-3 animate-spin" />
                              <span>{tr("Loading image...")}</span>
                            </div>
                          )}
                          
                          {/* Actual Image with Enhanced Preview */}
                          {showImage ? (
                            <div className="relative group">
                              <div className="relative overflow-hidden rounded-lg border bg-muted/20">
                                <img
                                  src={attachment.url}
                                  alt={attachment.caption || attachment.name || 'Image'}
                                  className="max-w-full md:max-w-[420px] max-h-[320px] w-full h-auto cursor-pointer transition-all duration-200 hover:scale-[1.02]"
                                  loading="lazy"
                                  onClick={() => setViewMediaUrl(attachment.url || null)}
                                  onLoad={() => {
                                    setImageLoadState((prev) => ({ ...prev, [attachmentKey]: 'loaded' }));
                                  }}
                                  onError={() => {
                                    setImageLoadState((prev) => ({ ...prev, [attachmentKey]: 'error' }));
                                  }}
                                  style={{ display: 'block' }}
                                />

                                {/* Preview overlay */}
                                <div className="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-200 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                  <div className="flex gap-2">
                                    <Button
                                      variant="secondary"
                                      size="sm"
                                      className="bg-white/90 hover:bg-white dark:bg-gray-800/90 dark:hover:bg-gray-700 shadow-lg"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        setPreviewAttachment(attachment);
                                      }}
                                      title="View full size"
                                    >
                                      <Eye className="w-4 h-4" />
                                    </Button>
                                    <Button
                                      variant="secondary"
                                      size="sm"
                                      className="bg-white/90 hover:bg-white dark:bg-gray-800/90 dark:hover:bg-gray-700 shadow-lg"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        const link = document.createElement('a');
                                        link.href = attachment.url || '';
                                        link.download = attachment.name || 'media';
                                        document.body.appendChild(link);
                                        link.click();
                                        document.body.removeChild(link);
                                      }}
                                      title="Download image"
                                    >
                                      <Download className="w-4 h-4" />
                                    </Button>
                                  </div>
                                </div>
                              </div>
                            </div>
                          ) : null}
                          {/* Fallback placeholder - shown when image fails */}
                          <div 
                            className="w-full max-w-full md:max-w-[420px] h-40 bg-accent/20 rounded-lg flex items-center justify-center"
                            style={{ display: showFallback ? 'flex' : 'none' }}
                          >
                            <ImageIcon className="w-8 h-8 text-muted-foreground" />
                            <span className="text-xs text-muted-foreground ml-2">
                              {attachment.url ? 'Image unavailable' : 'No image URL'}
                            </span>
                          </div>
                              </>
                            );
                          })()}
                          {/* Caption */}
                          {attachment.caption && (
                            <div className="text-sm opacity-85">
                              {attachment.caption}
                            </div>
                          )}
                        </div>
                      ) : attachment.type.startsWith('video/') ? (
                        <div className="space-y-2">
                          {/* Enhanced Video Player */}
                          {attachment.url ? (
                            <div className="relative group">
                              <div className="relative overflow-hidden rounded-lg border bg-muted/20">
                                <video
                                  src={attachment.url}
                                  controls
                                  preload="metadata"
                                  poster={attachment.url} // Use first frame as poster
                                  className="max-w-full md:max-w-[420px] max-h-[320px] w-full h-auto cursor-pointer transition-all duration-200 hover:scale-[1.02]"
                                  onClick={() => setViewMediaUrl(attachment.url || null)}
                                />

                                {/* Video overlay with play button */}
                                <div className="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all duration-200 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                  <div className="flex gap-2">
                                    <Button
                                      variant="secondary"
                                      size="sm"
                                      className="bg-white/90 hover:bg-white dark:bg-gray-800/90 dark:hover:bg-gray-700 shadow-lg rounded-full w-10 h-10 p-0"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        const video = (e.target as HTMLElement).closest('.relative')?.querySelector('video') as HTMLVideoElement;
                                        if (video) {
                                          if (video.paused) {
                                            video.play();
                                          } else {
                                            video.pause();
                                          }
                                        }
                                      }}
                                      title="Play/Pause"
                                    >
                                      <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M8 5v14l11-7z"/>
                                      </svg>
                                    </Button>
                                    <Button
                                      variant="secondary"
                                      size="sm"
                                      className="bg-white/90 hover:bg-white dark:bg-gray-800/90 dark:hover:bg-gray-700 shadow-lg"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        setPreviewAttachment(attachment);
                                      }}
                                      title="View full size"
                                    >
                                      <Eye className="w-4 h-4" />
                                    </Button>
                                    <Button
                                      variant="secondary"
                                      size="sm"
                                      className="bg-white/90 hover:bg-white dark:bg-gray-800/90 dark:hover:bg-gray-700 shadow-lg"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        const link = document.createElement('a');
                                        link.href = attachment.url || '';
                                        link.download = attachment.name || 'media';
                                        document.body.appendChild(link);
                                        link.click();
                                        document.body.removeChild(link);
                                      }}
                                      title="Download video"
                                    >
                                      <Download className="w-4 h-4" />
                                    </Button>
                                  </div>
                                </div>
                              </div>
                            </div>
                          ) : (
                            <div className="w-96 h-36 bg-accent/20 rounded-lg flex items-center justify-center border-2 border-dashed border-muted-foreground/20">
                              <div className="flex flex-col items-center gap-2">
                                <Video className="w-8 h-8 text-muted-foreground" />
                                <span className="text-xs text-muted-foreground dark:text-muted-foreground/70">
                                  {tr("Video unavailable")}
                                </span>
                              </div>
                            </div>
                          )}
                          {/* Caption */}
                          {attachment.caption && (
                            <div className="text-sm opacity-85">
                              {attachment.caption}
                            </div>
                          )}
                        </div>
                      ) : attachment.type.startsWith('audio/') ? (
                        <div className="space-y-2">
                          {/* Audio Player */}
                          {attachment.url ? (
                            <audio 
                              src={attachment.url}
                              controls
                              preload="metadata"
                              className="w-64"
                            />
                          ) : (
                            <div className="w-48 h-16 bg-accent/20 rounded-lg flex items-center justify-center">
                              <FileText className="w-6 h-6 text-muted-foreground" />
                              <span className="text-xs text-muted-foreground dark:text-muted-foreground/70 ml-2">
                                {tr("Audio unavailable")}
                              </span>
                            </div>
                          )}
                          {attachment.type && (
                            <div className="text-xs opacity-60">
                              {attachment.type}
                            </div>
                          )}
                          {/* Caption */}
                          {attachment.caption && (
                            <div className="text-sm opacity-85">
                              {attachment.caption}
                            </div>
                          )}
                        </div>
                      ) : (
                        <div className="space-y-2">
                          {/* Enhanced File attachment */}
                          <div className="relative group">
                            <div className="flex items-center gap-3 p-3 rounded-lg bg-muted/50 border hover:bg-muted/70 transition-colors cursor-pointer"
                                 onClick={() => attachment.url && window.open(attachment.url, '_blank')}>
                              <div className={`w-10 h-10 rounded-lg flex items-center justify-center transition-colors ${
                                isInternal
                                  ? 'bg-warning/20 group-hover:bg-warning/30'
                                  : isOutgoing
                                  ? 'bg-white/20 group-hover:bg-white/30'
                                  : 'bg-primary/10 group-hover:bg-primary/20'
                              }`}>
                                {getFileIcon(attachment.type)}
                              </div>
                              <div className="flex-1 min-w-0">
                                <p className="text-sm font-medium truncate">{attachment.name}</p>
                                <p className="text-xs text-muted-foreground">
                                  {formatFileSize(attachment.size)} • {getFileTypeLabel(attachment.type)}
                                </p>
                              </div>
                              <div className="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                {attachment.url && (
                                  <>
                                    <Button
                                      variant="ghost"
                                      size="sm"
                                      className="h-8 w-8 p-0 hover:bg-primary/10"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        setPreviewAttachment(attachment);
                                      }}
                                      title="Preview file"
                                    >
                                      <Eye className="w-4 h-4" />
                                    </Button>
                                    <Button
                                      variant="ghost"
                                      size="sm"
                                      className="h-8 w-8 p-0 hover:bg-primary/10"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        const link = document.createElement('a');
                                        link.href = attachment.url;
                                        link.download = attachment.name;
                                        document.body.appendChild(link);
                                        link.click();
                                        document.body.removeChild(link);
                                      }}
                                      title="Download file"
                                    >
                                      <Download className="w-4 h-4" />
                                    </Button>
                                  </>
                                )}
                              </div>
                            </div>
                          </div>
                          {/* Caption */}
                          {attachment.caption && (
                            <div className="text-sm opacity-85">
                              {attachment.caption}
                            </div>
                          )}
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              )}

              {/* Text content */}
              {message.content && (
                <p className={`text-sm leading-relaxed whitespace-pre-wrap ${message.pin && message.pin.length > 0 ? 'text-black' : ''}`}>
                  {(() => {
                    const content = typeof message.content === 'string'
                      ? message.content
                      : typeof message.content === 'object'
                        ? JSON.stringify(message.content)
                        : String(message.content);

                    return messageSearchQuery ? (
                      <span dangerouslySetInnerHTML={{
                        __html: highlightText(content, { searchQuery: messageSearchQuery })
                      }} />
                    ) : (
                      content
                    );
                  })()}
                </p>
              )}

              {/* Link Preview */}
              {message.content && extractFirstUrl(typeof message.content === 'string' ? message.content : String(message.content)) && (
                <LinkPreview url={extractFirstUrl(typeof message.content === 'string' ? message.content : String(message.content))!} />
              )}
            </div>
            
            {message?.reactions && Object.entries(message.reactions)?.length > 0 && (
              <div className="absolute -bottom-2 -right-2 flex gap-1">
                {Object.entries(message.reactions).filter(([phone, reaction]) => reaction?.emoji?.length>1).map(([phone, reaction]) => (
                  <Button
                    key={`${phone}-${reaction.emoji}`}
                    variant="outline"
                    size="sm"
                    className="h-6 px-1.5 py-0.5 text-xs bg-background border border-border shadow-sm hover:scale-105 transition-transform"
                    onClick={() => {
                      const currentUser = 'You';
                      if (reaction.users.includes(currentUser)) {
                        //removeReaction(message.id, reaction.emoji);
                      } else {
                        //addReaction(message.wamid, reaction.emoji);
                      }
                    }}
                  >
                    {reaction.emoji}
                  </Button>
                ))}
              </div>
            )}


            
          </div>
          
          <div className={`flex items-center gap-2 mt-2 ${isOutgoing || isInternal ? 'justify-end' : 'justify-start'}`}>
            {isAiBotReply && (
              <span
                className="inline-flex items-center gap-1 rounded-full border border-sky-300/60 bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700"
                title={`AI Bot${aiBotMeta?.model ? ` • ${aiBotMeta.model}` : ''}`}
              >
                <Bot className="h-3 w-3" />
                {tr("Bot")}
              </span>
            )}
            <span className="text-xs text-muted-foreground/70">
              {message.timestamp}
            </span>
            {getStatusIcon() && (
              <div className="flex items-center">
                {getStatusIcon()}
              </div>
            )}
          </div>
        </div>
      </div>

      <PinMessageDialog
        open={showPinDialog}
        onOpenChange={setShowPinDialog}
        onPin={(duration) => pinMessage((message.id), duration)}
        messageContent={message.content}
        hasExistingPinnedMessage={hasExistingPinnedMessage}
        existingPinnedMessage={existingPinnedMessage}
      />

      <AttachmentPreviewModal
        isOpen={!!previewAttachment}
        onClose={() => setPreviewAttachment(null)}
        attachment={previewAttachment}
      />
    </>
  );
}, (prevProps, nextProps) => {
  // Custom comparison function for React.memo
  const prevMessage = prevProps.message;
  const nextMessage = nextProps.message;

  return (
    prevMessage.id === nextMessage.id &&
    prevMessage.type === nextMessage.type &&
    prevMessage.content === nextMessage.content &&
    prevMessage.status === nextMessage.status &&
    prevMessage.agent === nextMessage.agent &&
    prevMessage.timestamp === nextMessage.timestamp &&
    prevMessage.isPinned === nextMessage.isPinned &&
    JSON.stringify(prevMessage.pin) === JSON.stringify(nextMessage.pin) &&
    prevMessage.wamid === nextMessage.wamid &&
    prevMessage.replyToWamid === nextMessage.replyToWamid &&
    JSON.stringify(prevMessage.reactions) === JSON.stringify(nextMessage.reactions) &&
    JSON.stringify(prevMessage.attachments) === JSON.stringify(nextMessage.attachments)
  );
});

// Export the memoized component as default
export { MessageBubbleInner as MessageBubble };
