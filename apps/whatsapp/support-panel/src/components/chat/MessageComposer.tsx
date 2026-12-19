import { tr } from '@/contexts/LanguageContext';
import React, { useState, useRef, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import {
  Send,
  Paperclip,
  Smile,
  MessageSquareText,
  FileStack,
  Zap,
  ToggleLeft,
  ToggleRight,
  X,
  FileText,
  Image as ImageIcon,
  Upload,
  Plus,
  ChevronDown
} from 'lucide-react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { Badge } from '@/components/ui/badge';
import { ScrollArea } from '@/components/ui/scroll-area';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';
import { useDragAndDrop } from '@/hooks/useDragAndDrop';
import { useTypingIndicator } from '@/hooks/useTypingIndicator';
import { api } from '@/services/http';
import { adminApi } from '@/services/adminApi';
import { Template } from '@/redux/types';
import { TemplateModal } from '../dialogs/TemplateModal';
import { replaceTemplateParameters } from '@/utils/templateFallbacks';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import * as constants from '@/redux/constants/chatConstants';
import { formatMessageTime } from '@/utils/timeFormatters';
import { useAuth } from '@/contexts/AuthContext';
import { canSendMessage } from '@/utils/messageRules';
import { FilePreview } from './FilePreview';
import { EmojiPicker } from '@/components/ui/EmojiPicker';
import { AudioRecorder } from '@/components/ui/AudioRecorder';
import { MultiImageComposer } from './MultiImageComposer';

// Fallback templates if API fails - keeping same structure as before
const fallbackTemplateMessages = [
  {
    id: 1,
    title: 'Order Confirmation',
    content: 'Hi {name}, this is your support team. Your order {order_id} is confirmed and will be delivered today. Track here: {tracking_link}.'
  },
  {
    id: 2,
    title: 'Prescription Request',
    content: 'Hi {name}, please share a clear photo of your prescription so we can proceed.'
  },
  {
    id: 3,
    title: 'Insurance Update',
    content: 'We\'ve submitted your claim to {insurer}. We\'ll update you once approved.'
  }
];



import { EMOJI_CATEGORIES, getEmojisByCategory } from '@/utils/emojiManager';

export const MessageComposer = () => {
  const [message, setMessage] = useState('');
  const [isSending, setIsSending] = useState(false);
  const [isInternal, setIsInternal] = useState(false);
  const [attachedFiles, setAttachedFiles] = useState<File[]>([]);
  const [showEmojiPicker, setShowEmojiPicker] = useState(false);
  const [selectedCategory, setSelectedCategory] = useState('smiley');
  const [isMobileQuickRepliesOpen, setIsMobileQuickRepliesOpen] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  // Get current category emojis
  const currentCategoryEmojis = getEmojisByCategory(selectedCategory);
  const textareaRef = useRef<HTMLTextAreaElement>(null);
  const prevConversationRef = useRef<number | null>(null);
  const { selectedConversation, replyingTo, cancelReply, selectedConversationData, addMessage, messages } = useChatRedux();
  const { toast } = useToast();
  const dispatch = useAppDispatch();
  const { user } = useAuth();

  // Get templates and quick replies from Redux state
  const { templates, loading: templatesLoading } = useAppSelector(state => state.templates);
  const { quickReplies, loading: quickRepliesLoading } = useAppSelector(state => state.quickReplies);

  // Check if conversation is assigned to current user
  const isConversationAssignedToMe = selectedConversationData?.assigned_to?.toString() === user?.id?.toString();
  const isSessionActive = Boolean(isConversationAssignedToMe);

  // Filter quick replies based on user's department
  const filteredQuickReplies = Array.isArray(quickReplies) ? quickReplies.filter((qr: any) =>
    !qr.department_id || qr.department_id === user?.department_id
  ) : [];

  // Modal state
  const [isTemplateModalOpen, setIsTemplateModalOpen] = useState(false);
  const [isMultiImageDialogOpen, setIsMultiImageDialogOpen] = useState(false);
  const [imagesForMultiDialog, setImagesForMultiDialog] = useState<File[]>([]);

  // Typing indicator
  const { setUserTyping, isTyping } = useTypingIndicator(selectedConversation);

  // Drag and drop for file uploads
  const { isDragging, error, bindDropzone, clearError } = useDragAndDrop({
    onFilesDropped: (files) => {
      setAttachedFiles(prev => [...prev, ...files]);
      toast({
        title: "Files attached",
        description: `${files.length} file(s) attached successfully`,
        className: "border-blue-200 bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300"
      });
    },
    accept: ['image/*', 'video/*', '.pdf', '.doc', '.docx', '.txt', '.xls', '.xlsx', '.ppt', '.pptx'],
    maxFiles: 10,
    maxSize: 1 * 1024 * 1024 // 1MB
  });

  // Handle typing indicator
  useEffect(() => {
    const timeoutId = setTimeout(() => {
      if (isTyping) {
        setUserTyping(false);
      }
    }, 1000);

    return () => clearTimeout(timeoutId);
  }, [message, isTyping, setUserTyping]);

  // Handle conversation switching: save current message as draft and load new draft
  useEffect(() => {
    // Save current message as draft for previous conversation if there's unsent text
    if (prevConversationRef.current && (message.trim() || attachedFiles.length > 0)) {
      const prevDraftKey = `draft-${prevConversationRef.current}`;
      const draftData = {
        message: message.trim(),
        attachedFiles: attachedFiles.map(file => ({
          name: file.name,
          size: file.size,
          type: file.type,
          lastModified: file.lastModified
        }))
      };
      sessionStorage.setItem(prevDraftKey, JSON.stringify(draftData));
    }

    // Update previous conversation reference
    prevConversationRef.current = selectedConversation;

    if (selectedConversation) {
      const draftKey = `draft-${selectedConversation}`;
      const draftContent = sessionStorage.getItem(draftKey);

      if (draftContent) {
        try {
          const parsed = JSON.parse(draftContent);
          if (typeof parsed === 'object' && parsed.message) {
            setMessage(parsed.message);
            // Note: We can't restore File objects from sessionStorage
            // Files would need to be re-selected by the user
          } else if (typeof parsed === 'string') {
            setMessage(parsed);
          } else {
            setMessage(String(draftContent));
          }
        } catch {
          // Not JSON, treat as plain string
          setMessage(draftContent);
        }

        // Remove the draft after loading it
        sessionStorage.removeItem(draftKey);

        // Focus on the textarea to allow editing
        setTimeout(() => {
          if (textareaRef.current) {
            textareaRef.current.focus();
            // Position cursor at the end
            const currentMessage = textareaRef.current.value;
            textareaRef.current.setSelectionRange(currentMessage.length, currentMessage.length);
          }
        }, 100);
      } else {
        // No draft exists, clear the message and attachments
        setMessage('');
        setAttachedFiles([]);
      }
    } else {
      // No conversation selected, clear everything
      setMessage('');
      setAttachedFiles([]);
    }
  }, [selectedConversation]);

  // Allow other UI parts (e.g. CustomerCard Share buttons) to prefill composer text.
  useEffect(() => {
    const handleExternalSetMessage = (event: Event) => {
      const customEvent = event as CustomEvent<{ conversationId?: number; message?: string; append?: boolean }>;
      const payload = customEvent.detail || {};
      if (!selectedConversation || payload.conversationId !== selectedConversation) return;
      const incoming = String(payload.message || '').trim();
      if (!incoming) return;

      setMessage((prev) => {
        if (payload.append && prev.trim()) {
          return `${prev.trim()}\n${incoming}`;
        }
        return incoming;
      });

      setTimeout(() => {
        if (textareaRef.current) {
          textareaRef.current.focus();
          const currentMessage = textareaRef.current.value;
          textareaRef.current.setSelectionRange(currentMessage.length, currentMessage.length);
        }
      }, 0);
    };

    window.addEventListener('composer:set-message', handleExternalSetMessage as EventListener);
    return () => window.removeEventListener('composer:set-message', handleExternalSetMessage as EventListener);
  }, [selectedConversation]);
// Templates and quick replies are now loaded globally in App.tsx - no need to fetch here
// This component now uses the already-loaded data from Redux state
  // Handle template modal send
  const handleTemplateSend = async (templateData: any, parameterValues: string[], buttonParams: any = [], placeholderNamesParam?: string[], selectedTemplateParam?: any) => {

    // Check if conversation is assigned to current user
    if (!isConversationAssignedToMe) {
      toast({
        title: "Conversation not assigned",
        description: "This conversation is not assigned to you. You cannot send templates.",
        variant: "destructive"
      });
      return;
    }

    const templateStartTime = performance.now();


    try {

      const contentProcessingStart = performance.now();
      let content = templateData.template || templateData.body || '';

      // Clean up HTML-like tags
      content = content.replace(/<br\s*\/?>/gi, '\n')
                      .replace(/<\/br\s*>/gi, '')
                      .replace(/\r\n/g, '\n')
                      .replace(/\r/g, '\n')
                      .trim();

      const contentProcessingEnd = performance.now();

      // Replace placeholders with parameter values or fallbacks

      const templateReplaceStart = performance.now();
      const finalMessage = replaceTemplateParameters(content, parameterValues);
      const templateReplaceEnd = performance.now();



      if (!selectedConversation) {
        throw new Error('No conversation selected');
      }

      // ⚡ INSTANT TEMPLATE DISPLAY

      const instantTemplateMessage = {
        id: Date.now(),
        type: 'sent',
        content: finalMessage,
        timestamp: formatMessageTime(new Date().toISOString()),
        status: 'sending', // Show sending state
        agent: user?.name || 'Agent',
  // replyTo removed: only WhatsApp ID reply
        attachments: []
      };

      // Add to Redux instantly for immediate display
      dispatch({
        type: constants.ADD_MESSAGE_SUCCESS,
        payload: {
          conversationId: selectedConversation,
          message: instantTemplateMessage
        }
      });

      // 📨 BACKGROUND API CALL (non-blocking)

      const templateApiPromise = (async () => {
        try {
          // Handle parameter format based on template
          let params: any = null;
          let processedBody = finalMessage;

          // If template has placeholders but expects 0 parameters, replace them in body
          if (templateData?.placeholders === 0 && (placeholderNamesParam || []).length > 0) {
            // Replace placeholders directly in the body content
            processedBody = finalMessage; // Already processed by replaceTemplateParameters
            params = null; // Don't send separate parameters
          } else if (templateData?.parameter_format === 'named') {
            // For named parameters, create object with parameter names as keys
            params = {};
            (placeholderNamesParam || []).forEach((name, index) => {
              params[name] = parameterValues[index] || '';
            });
          } else {
            // For positional parameters, create object with numeric string keys
            params = {};
            parameterValues.forEach((value, index) => {
              params[index.toString()] = value || '';
            });
          }

          let templateRequest: any = {
            conversation_id: selectedConversation,
            template_id: templateData?.id,
            name: templateData?.name,
            language: templateData?.language,
            params: parameterValues,
            button_params: {}
          };

          // Populate button_params with the button values
          if (buttonParams && buttonParams.length > 0) {
            buttonParams.forEach((param: any, index: number) => {
              // Special handling for payment_link template
              if (templateData?.name === 'payment_link') {
                const urlMatch = param.match(/\/([^\/]+)$/);
                templateRequest.button_params[index.toString()] = String(urlMatch ? urlMatch[1] : param || '');
              } else {
                templateRequest.button_params[index.toString()] = String(param || '');
              }
            });
          }

          // Add the processed body content
          templateRequest.body = processedBody;

          const templateResponse = await api.sendTemplate(templateRequest);

          // Update message status to sent
          dispatch({
            type: constants.UPDATE_MESSAGE_STATUS_SUCCESS,
            payload: {
              conversationId: selectedConversation,
              messageId: instantTemplateMessage.id,
              status: 'sent'
            }
          });

          return templateResponse;
        } catch (error) {
          

          // Update message status to failed
          dispatch({
            type: constants.UPDATE_MESSAGE_STATUS_SUCCESS,
            payload: {
              conversationId: selectedConversation,
              messageId: instantTemplateMessage.id,
              status: 'failed'
            }
          });

          return null;
        }
      })();

      

      // Clear any reply state
      if (replyingTo) {
        cancelReply();
      }

      const totalTemplateTime = performance.now() - templateStartTime;

      toast({
        title: "Template Sent",
        description: "Your template message has been delivered",
        className: "border-green-200 bg-green-50 dark:bg-green-900/30 text-green-800 dark:text-green-300"
      });


    } catch (error) {
      const errorTime = performance.now() - templateStartTime;
      
      console.error('⏱️ Template send failed after:', errorTime.toFixed(2), 'ms');
      toast({
        title: "Failed to send template",
        description: error instanceof Error ? error.message : "An unexpected error occurred",
        variant: "destructive"
      });
    }
  };

  const handleMessageChange = (value: string) => {
    setMessage(value);
    if (!isTyping && value.length > 0) {
      setUserTyping(true);
    }
    if (error) {
      clearError();
    }
    
    // Auto-resize textarea on all devices
    if (textareaRef.current) {
      textareaRef.current.style.height = 'auto';
      textareaRef.current.style.height = `${Math.min(textareaRef.current.scrollHeight, 128)}px`; // max-h-32 = 128px
    }
  };

  const handleSend = () => {
    if (!isConversationAssignedToMe) {
      toast({
        title: "Conversation not assigned",
        description: "This conversation is not assigned to you. You cannot send messages.",
        variant: "destructive"
      });
      return;
    }

    if(!canSendMessage(messages)) {
      toast({
        title: "Cannot send message",
        description: "Please wait for the customer to reply before sending another message.",
        variant: "destructive"
      });
      return;
    }

    // SIMPLE APPROACH - like the original working backup
    if (message.trim() || attachedFiles.length > 0) {
      setIsSending(true);

      const messageContent = message.trim() || (attachedFiles.length > 0 ? '' : '');

      // Use the simple addMessage call like the backup version
      addMessage(messageContent, isInternal ? 'internal' : 'sent', attachedFiles);

      // Clear inputs
      setMessage('');
      setAttachedFiles([]);
      if (replyingTo) {
        cancelReply();
      }

      // Remove draft after sending
      if (selectedConversation) {
        const draftKey = `draft-${selectedConversation}`;
        sessionStorage.removeItem(draftKey);
      }

      // Keep focus on textarea to prevent keyboard from closing on mobile
      // Use requestAnimationFrame for more reliable focus timing
      requestAnimationFrame(() => {
        if (textareaRef.current) {
          textareaRef.current.focus();
          // Force scroll to bottom to ensure cursor is visible
          textareaRef.current.scrollTop = textareaRef.current.scrollHeight;
        }
        setIsSending(false);
      });
    }
  };

  const handleTextareaBlur = (e: React.FocusEvent) => {
    // Prevent blur when sending to keep keyboard open
    if (isSending) {
      e.preventDefault();
      e.stopPropagation();
      // Keep focus on textarea
      if (textareaRef.current) {
        textareaRef.current.focus();
      }
    }
  };

  const handleKeyPress = (e: React.KeyboardEvent) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSend();
    }
  };

  const handlePaste = async (e: React.ClipboardEvent) => {
    const items = e.clipboardData?.items;
    if (!items) return;

    const acceptedTypes = [
      'image/*',
      'video/*',
      'application/pdf',
      'application/msword',
      'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'text/plain',
      'application/vnd.ms-excel',
      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'application/vnd.ms-powerpoint',
      'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    ];

    let filesAttached = 0;
    let textPasted = false;
    let pastedText = '';

    for (let i = 0; i < items.length; i++) {
      const item = items[i];

      // Check if it's a supported file type
      const isAccepted = acceptedTypes.some(type => {
        if (type.endsWith('/*')) {
          return item.type.startsWith(type.slice(0, -1));
        }
        return item.type === type;
      });

      if (isAccepted && item.type === 'text/plain') {
        // Handle text pasting
        item.getAsString((text) => {
          pastedText += text;
          textPasted = true;
        });
      } else if (isAccepted) {
        // Handle file pasting
        try {
          const file = item.getAsFile();
          if (file && file.size > 0) {
            // Validate file size (max 1MB like other uploads)
            const maxSize = 1 * 1024 * 1024; // 1MB
            if (file.size > maxSize) {
              toast({
                title: "File too large",
                description: `${file.name || 'Pasted file'} is larger than 1MB and cannot be attached.`,
                variant: "destructive"
              });
              continue;
            }

            // Create a more descriptive filename for pasted files
            const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
            let extension = '';
            if (item.type === 'application/pdf') extension = 'pdf';
            else if (item.type === 'application/msword') extension = 'doc';
            else if (item.type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') extension = 'docx';
            else if (item.type === 'text/plain') extension = 'txt';
            else if (item.type === 'application/vnd.ms-excel') extension = 'xls';
            else if (item.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') extension = 'xlsx';
            else if (item.type === 'application/vnd.ms-powerpoint') extension = 'ppt';
            else if (item.type === 'application/vnd.openxmlformats-officedocument.presentationml.presentation') extension = 'pptx';
            else if (item.type.startsWith('image/')) extension = item.type.split('/')[1] || 'png';
            else if (item.type.startsWith('video/')) extension = item.type.split('/')[1] || 'mp4';
            else extension = 'file';

            const newFileName = `pasted-${extension}-${timestamp}.${extension}`;

            // Create a new File object to ensure it's properly formatted
            const renamedFile = new File([file], newFileName, {
              type: file.type,
              lastModified: Date.now()
            });

            setAttachedFiles(prev => [...prev, renamedFile]);
            filesAttached++;

            toast({
              title: "File pasted",
              description: `${renamedFile.name} attached successfully. Click Send to share it.`,
              className: "border-green-200 bg-green-50 dark:bg-green-900/30 text-green-800 dark:text-green-300"
            });
          } else {
            toast({
              title: "Paste failed",
              description: "Could not process the pasted file. Try copying the file again.",
              variant: "destructive"
            });
          }
        } catch (error) {

          toast({
            title: "Paste failed",
            description: "An error occurred while processing the pasted file.",
            variant: "destructive"
          });
        }
      }
    }

    // Prevent default paste behavior if we handled files or text
    if (filesAttached > 0 || textPasted) {
      e.preventDefault();

      // Insert pasted text into the message
      if (textPasted) {
        const textarea = textareaRef.current;
        if (textarea) {
          const start = textarea.selectionStart || 0;
          const end = textarea.selectionEnd || 0;
          const newMessage = message.slice(0, start) + pastedText + message.slice(end);
          setMessage(newMessage);

          // Reset cursor position after text insertion
          setTimeout(() => {
            textarea.focus();
            textarea.setSelectionRange(start + pastedText.length, start + pastedText.length);
          }, 0);
        } else {
          setMessage(prev => prev + pastedText);
        }
      }
    }
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    const validFiles = files.filter(file => {
      const maxSize = 1 * 1024 * 1024; // 1MB
      if (file.size > maxSize) {
        toast({
          title: "File too large",
          description: `${file.name} is larger than 1MB`,
          variant: "destructive"
        });
        return false;
      }
      return true;
    });

    // Check if there are images in the new files
    const imageFiles = validFiles.filter(file => file.type.startsWith('image/'));

    // Check if there are already images attached
    const existingImages = attachedFiles.filter(file => file.type.startsWith('image/'));

    // If there are images in the new selection AND (there are already images attached OR multiple images in selection), open multi-image dialog
    if (imageFiles.length > 0 && (existingImages.length > 0 || imageFiles.length > 1)) {
      const allImages = [...existingImages, ...imageFiles];
      setImagesForMultiDialog(allImages);
      setIsMultiImageDialogOpen(true);
    } else {
      // Otherwise, just add the files normally
      setAttachedFiles(prev => [...prev, ...validFiles]);
    }

    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const removeFile = (index: number) => {
    setAttachedFiles(prev => prev.filter((_, i) => i !== index));
  };

  const insertEmoji = (emoji: string) => {
    const textarea = textareaRef.current;
    if (textarea) {
      const start = textarea.selectionStart || 0;
      const end = textarea.selectionEnd || 0;
      const newMessage = message.slice(0, start) + emoji + message.slice(end);
      setMessage(newMessage);
      
      // Reset cursor position after emoji insertion
      setTimeout(() => {
        textarea.focus();
        textarea.setSelectionRange(start + emoji.length, start + emoji.length);
      }, 0);
    } else {
      setMessage(prev => prev + emoji);
    }
    setShowEmojiPicker(false);
  };

  return (
    <>
      <div 
        className={`border-t border-border/60 bg-background/90 backdrop-blur-sm relative transition-colors shadow-[0_-2px_8px_-2px_rgba(0,0,0,0.1)] z-10 ${
          isDragging ? 'bg-primary/5 border-primary/30' : ''
        }`}
        style={{ paddingBottom: 'max(0.25rem, env(safe-area-inset-bottom))' }}
        {...bindDropzone}
      >
      {/* Drag and drop overlay */}
      {isDragging && (
        <div className="absolute inset-0 bg-primary/10 border-2 border-dashed border-primary/50 z-20 flex items-center justify-center">
          <div className="text-center">
            <Upload className="w-12 h-12 mx-auto mb-2 text-primary" />
            <p className="text-lg font-semibold text-primary">{tr("Drop files here")}</p>
            <p className="text-sm text-muted-foreground">{tr("Up to 10 files, 1MB each")}</p>
          </div>
        </div>
      )}

      {/* Error message */}
      {error && (
        <div className="px-5 py-2 bg-destructive/10 border-b border-destructive/20">
          <div className="flex items-center justify-between">
            <p className="text-sm text-destructive">{error}</p>
            <Button
              variant="ghost"
              size="sm"
              className="h-6 w-6 p-0"
              onClick={clearError}
            >
              <X className="w-3 h-3" />
            </Button>
          </div>
        </div>
      )}

      {/* Subtle gradient overlay kept behind interactive content */}
      <div className="absolute inset-0 bg-gradient-to-t from-primary/5 to-accent/10 pointer-events-none" />
      
      {/* Reply indicator */}
      {replyingTo && (
        <div className="px-3 md:px-6 py-2 md:py-3 bg-muted/30 border-b border-border/30 relative z-10">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <div className="w-1 h-10 bg-primary rounded-full" />
              <div>
                <p className="text-xs font-semibold text-muted-foreground">{tr("Replying to")}</p>
                <p className="text-sm text-foreground line-clamp-1">{replyingTo.content}</p>
              </div>
            </div>
            <Button
              variant="ghost"
              size="sm"
              className="h-6 w-6 p-0"
              onClick={() => cancelReply()}
            >
              <X className="w-3 h-3" />
            </Button>
          </div>
        </div>
      )}

      {/* Enhanced Composer with better spacing */}
      <div className="p-2 md:px-4 md:py-3 bg-background min-w-0 relative z-10">
        {/* Mobile: WhatsApp-style layout */}
        <div className="flex md:hidden items-center gap-2 min-w-0">
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                variant="ghost"
                size="sm"
                className="h-9 w-9 p-0 flex-shrink-0"
                disabled={!isConversationAssignedToMe}
              >
                <Plus className="w-5 h-5" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-48">
              <DropdownMenuItem onClick={() => setIsTemplateModalOpen(true)}>
                <FileStack className="w-4 h-4 mr-2" />
                {tr("Templates")}
              </DropdownMenuItem>
              <DropdownMenuItem onClick={() => setIsMobileQuickRepliesOpen(true)}>
                <Zap className="w-4 h-4 mr-2" />
                {tr("Quick Replies")}
              </DropdownMenuItem>
              <DropdownMenuItem onClick={() => fileInputRef.current?.click()}>
                <Paperclip className="w-4 h-4 mr-2" />
                {tr("Attachments")}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>

          {/* Quick Replies Dropdown for Mobile */}
          <DropdownMenu open={isMobileQuickRepliesOpen} onOpenChange={setIsMobileQuickRepliesOpen}>
            <DropdownMenuTrigger asChild>
              <button className="hidden" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="bg-popover border border-border/40 w-80 max-h-none">
              <ScrollArea className="h-80">
                {quickRepliesLoading ? (
                  <DropdownMenuItem disabled className="text-muted-foreground">
                    {tr("Loading quick replies...")}
                  </DropdownMenuItem>
                ) : filteredQuickReplies.length > 0 ? (
                  [...filteredQuickReplies].sort((a, b) => a.content.localeCompare(b.content)).map((qr: any) => (
                    <DropdownMenuItem
                      key={`mobile-${qr.id}`}
                      className="hover:bg-accent/30 cursor-pointer py-2 px-3"
                      onClick={() => {
                        setMessage(qr.content);
                        setIsMobileQuickRepliesOpen(false);
                      }}
                    >
                      <div className="text-sm leading-relaxed break-words line-clamp-3">
                        {qr.content}
                      </div>
                    </DropdownMenuItem>
                  ))
                ) : (
                  <DropdownMenuItem disabled className="text-muted-foreground">
                    {tr("No quick replies available")}
                  </DropdownMenuItem>
                )}
              </ScrollArea>
            </DropdownMenuContent>
          </DropdownMenu>

          <Textarea
            ref={textareaRef}
            value={message}
            onChange={(e) => handleMessageChange(e.target.value)}
            onKeyPress={handleKeyPress}
            onPaste={handlePaste}
            onBlur={handleTextareaBlur}
            placeholder={isInternal ? "Type..." : "Message..."}
            className={`resize-none text-base md:text-sm overflow-y-auto flex-1 min-w-0 border ${
              isInternal
                ? 'bg-amber-50/80 dark:bg-amber-900/20 border-amber-200 dark:border-amber-700'
                : 'bg-background border-border/70 text-foreground placeholder:text-muted-foreground'
            }`}
            style={{ minHeight: '36px', maxHeight: '120px' }}
            rows={1}
          />

          <span
            title={isSessionActive ? 'WhatsApp session active' : 'WhatsApp session inactive / read-only'}
            className={`h-2.5 w-2.5 rounded-full flex-shrink-0 ${isSessionActive ? 'bg-emerald-500' : 'bg-red-500'}`}
          />

          <Button
            onClick={handleSend}
            disabled={(!message.trim() && attachedFiles.length === 0) || !canSendMessage(messages) || !isConversationAssignedToMe}
            className={`h-9 w-9 p-0 flex-shrink-0 font-semibold flex items-center justify-center rounded-full ${
              !isConversationAssignedToMe
                ? 'bg-red-500 hover:bg-red-600 text-white'
                : isInternal
                ? 'bg-amber-600 hover:bg-amber-700 text-white'
                : 'bg-primary hover:bg-primary-dark text-primary-foreground'
            }`}
          >
            <Send className="w-4 h-4" />
          </Button>
        </div>

        {/* Desktop: WhatsApp-like one-row layout */}
        <div className="hidden md:block">
          {/* Attached Files */}
          {attachedFiles.length > 0 && (
            <div className="mb-3">
              <div className="flex flex-wrap gap-2">
                {attachedFiles.map((file, index) => (
                  <FilePreview
                    key={index}
                    file={file}
                    index={index}
                    onRemove={removeFile}
                  />
                ))}
              </div>
            </div>
          )}

          <div className="flex flex-wrap items-center gap-x-2 gap-y-2 min-w-0">
            <div className="order-2 flex items-center gap-1">
              <EmojiPicker
                trigger={
                  <Button
                    variant="ghost"
                    size="sm"
                    className="h-9 w-9 p-0 flex-shrink-0 rounded-lg bg-transparent hover:bg-muted"
                  >
                    <Smile className="w-5 h-5" />
                  </Button>
                }
                onEmojiSelect={insertEmoji}
              />
            </div>

            <Textarea
              ref={textareaRef}
              value={message}
              onChange={(e) => handleMessageChange(e.target.value)}
              onKeyPress={handleKeyPress}
              onPaste={handlePaste}
              onBlur={handleTextareaBlur}
              placeholder={isInternal ? "Add internal note..." : "Type a message..."}
              className={`order-1 resize-none text-sm w-full min-w-0 rounded-xl border ${
                isInternal
                  ? 'bg-amber-50/80 dark:bg-amber-900/20 border-amber-200 dark:border-amber-700'
                  : 'bg-background border-border text-foreground placeholder:text-muted-foreground'
              }`}
              style={{ minHeight: '50px', maxHeight: '120px' }}
              rows={1}
            />

            <Tooltip>
              <TooltipTrigger asChild>
                <span
                  className={`order-3 h-2.5 w-2.5 rounded-full flex-shrink-0 ${isSessionActive ? 'bg-emerald-500' : 'bg-red-500'}`}
                />
              </TooltipTrigger>
              <TooltipContent>
                <p>{isSessionActive ? 'WhatsApp session active' : 'WhatsApp session inactive / read-only'}</p>
              </TooltipContent>
            </Tooltip>

            <div className="order-4 ml-auto flex items-center gap-1.5">
              <div className="order-3 flex items-center gap-0">
                <Button
                  onClick={handleSend}
                  disabled={(!message.trim() && attachedFiles.length === 0) || !canSendMessage(messages) || !isConversationAssignedToMe}
                  className={`h-9 px-4 rounded-r-none ${
                    !isConversationAssignedToMe || !canSendMessage(messages)
                      ? 'bg-red-500 hover:bg-red-600 text-white'
                      : isInternal
                      ? 'bg-amber-600 hover:bg-amber-700 text-white'
                      : 'bg-primary hover:bg-primary-dark text-primary-foreground'
                  }`}
                >
                  <Send className="w-4 h-4 mr-1.5" />
                  {isInternal ? 'Note' : 'Send'}
                </Button>

                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button
                      variant="default"
                      className={`h-9 px-2 rounded-l-none border-l border-white/20 ${
                        !isConversationAssignedToMe
                          ? 'bg-red-500 hover:bg-red-600 text-white'
                          : isInternal
                          ? 'bg-amber-600 hover:bg-amber-700 text-white'
                          : 'bg-primary hover:bg-primary-dark text-primary-foreground'
                      }`}
                    >
                      <ChevronDown className="w-4 h-4" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end" className="bg-popover border border-border/40 w-80 max-h-none">
                    <ScrollArea className="h-80">
                      {quickRepliesLoading ? (
                        <DropdownMenuItem disabled className="text-muted-foreground">
                          {tr("Loading quick replies...")}
                        </DropdownMenuItem>
                      ) : filteredQuickReplies.length > 0 ? (
                        [...filteredQuickReplies].sort((a, b) => a.content.localeCompare(b.content)).map((qr: any) => (
                          <DropdownMenuItem
                            key={`desktop-send-${qr.id}`}
                            className="hover:bg-accent/30 cursor-pointer py-2 px-3"
                            onClick={() => setMessage(qr.content)}
                          >
                            <div className="text-sm leading-relaxed break-words line-clamp-3">
                              {qr.content}
                            </div>
                          </DropdownMenuItem>
                        ))
                      ) : (
                        <DropdownMenuItem disabled className="text-muted-foreground">
                          {tr("No quick replies available")}
                        </DropdownMenuItem>
                      )}
                    </ScrollArea>
                  </DropdownMenuContent>
                </DropdownMenu>
              </div>

              <Button
                variant="ghost"
                size="sm"
                aria-label="Attach files"
                title="Attach files"
                className="order-1 h-9 w-9 p-0 rounded-lg text-slate-600 hover:bg-slate-100"
                onClick={() => fileInputRef.current?.click()}
                disabled={!isConversationAssignedToMe}
              >
                {attachedFiles.length > 0 ? <Plus className="w-5 h-5" /> : <Paperclip className="w-5 h-5" />}
              </Button>

              <Button
                variant="outline"
                size="sm"
                className="order-2 h-9 px-3 rounded-lg text-xs font-semibold"
                onClick={() => setIsTemplateModalOpen(true)}
                disabled={!isConversationAssignedToMe}
              >
                <FileStack className="w-4 h-4 mr-1.5" />
                {tr("Templates")}
              </Button>
            </div>
          </div>
        </div>

        {/* Hidden file input */}
        <input
          ref={fileInputRef}
          type="file"
          multiple
          accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.txt,.xls,.xlsx,.ppt,.pptx"
          onChange={handleFileSelect}
          className="hidden"
        />
      </div>
    </div>

    {/* Template Modal */}
    <TemplateModal
      isOpen={isTemplateModalOpen}
      onClose={() => setIsTemplateModalOpen(false)}
      onSendTemplate={handleTemplateSend}
      templates={templates}
      conversationData={selectedConversationData}
      user={user}
    />

    {/* Multi Image Composer */}
    <MultiImageComposer
      isOpen={isMultiImageDialogOpen}
      onClose={() => setIsMultiImageDialogOpen(false)}
      images={imagesForMultiDialog}
      onImagesSent={() => {
        setAttachedFiles([]);
        setImagesForMultiDialog([]);
        setIsMultiImageDialogOpen(false);
      }}
    />

    </>
  );
};
