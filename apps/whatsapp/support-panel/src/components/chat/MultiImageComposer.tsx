import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect, useRef } from 'react';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { X, Send, Image as ImageIcon } from 'lucide-react';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useToast } from '@/hooks/use-toast';
import { canSendMessage } from '@/utils/messageRules';
import { useAuth } from '@/contexts/AuthContext';

interface ImageWithMessage {
  file: File;
  message: string;
}

interface MultiImageComposerProps {
  isOpen: boolean;
  onClose: () => void;
  images: File[];
  onImagesSent: () => void;
  onAddMoreImages?: (files: File[]) => void;
}

export const MultiImageComposer: React.FC<MultiImageComposerProps> = ({
  isOpen,
  onClose,
  images,
  onImagesSent
}) => {
  const [imageMessages, setImageMessages] = useState<ImageWithMessage[]>(
    images.map(file => ({ file, message: '' }))
  );
  const [isSending, setIsSending] = useState(false);
  const addMoreFileInputRef = useRef<HTMLInputElement>(null);

  const { addMessage, messages, selectedConversationData } = useChatRedux();
  const { toast } = useToast();
  const { user } = useAuth();

  // Update imageMessages when images prop changes
  useEffect(() => {
    setImageMessages(images.map(file => ({ file, message: '' })));
  }, [images]);

  // Check if conversation is assigned to current user
  const isConversationAssignedToMe = selectedConversationData?.assigned_to?.toString() === user?.id?.toString();

  const handleMessageChange = (index: number, message: string) => {
    setImageMessages(prev => prev.map((item, i) =>
      i === index ? { ...item, message } : item
    ));
  };

  const removeImage = (index: number) => {
    setImageMessages(prev => prev.filter((_, i) => i !== index));
  };

  const handleAddMoreImages = (e: React.ChangeEvent<HTMLInputElement>) => {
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

    if (validFiles.length > 0) {
      // Add new images to the existing ones
      const newImageMessages = validFiles.map(file => ({ file, message: '' }));
      setImageMessages(prev => [...prev, ...newImageMessages]);
    }

    if (addMoreFileInputRef.current) {
      addMoreFileInputRef.current.value = '';
    }
  };

  const handleSend = async () => {
    if (!isConversationAssignedToMe) {
      toast({
        title: "Conversation not assigned",
        description: "This conversation is not assigned to you. You cannot send messages.",
        variant: "destructive"
      });
      return;
    }

    if (!canSendMessage(messages)) {
      toast({
        title: "Cannot send message",
        description: "Please wait for the customer to reply before sending another message.",
        variant: "destructive"
      });
      return;
    }

    if (imageMessages.length === 0) {
      onClose();
      return;
    }

    setIsSending(true);

    try {
      // Send each image with its individual message sequentially with delay
      for (let i = 0; i < imageMessages.length; i++) {
        const { file, message } = imageMessages[i];
        
        // Send the image
        await addMessage(message.trim() || '', 'sent', [file]);
        
        // Wait 1 second before sending next image (except for the last one)
        if (i < imageMessages.length - 1) {
          await new Promise(resolve => setTimeout(resolve, 3000));
        }
      }

      toast({
        title: "Images sent",
        description: `${imageMessages.length} image${imageMessages.length > 1 ? 's' : ''} sent successfully`,
        className: "border-green-200 bg-green-50 text-green-800"
      });

      onImagesSent();
      onClose();
    } catch (error) {
      console.error('Error sending images:', error);
      toast({
        title: "Failed to send images",
        description: "Some images may not have been sent. Please try again.",
        variant: "destructive"
      });
    } finally {
      setIsSending(false);
    }
  };

  const handleClose = () => {
    if (!isSending) {
      onClose();
    }
  };

  if (imageMessages.length === 0) {
    return null;
  }

  return (
    <Dialog open={isOpen} onOpenChange={handleClose}>
      <DialogContent className="max-w-2xl max-h-[90vh] overflow-hidden">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <ImageIcon className="w-5 h-5" />
            {tr("Send Multiple Images")}
          </DialogTitle>
          <DialogDescription>
            {tr("Add a message for each image. Leave blank for images without captions.")}
          </DialogDescription>
        </DialogHeader>

        <div className="flex-1 overflow-y-auto max-h-[60vh] space-y-4">
          {imageMessages.map((item, index) => (
            <div key={index} className="border rounded-lg p-4 bg-muted/20">
              <div className="flex items-start gap-4">
                {/* Image Preview */}
                <div className="flex-shrink-0">
                  <div className="w-20 h-20 rounded-lg overflow-hidden bg-muted flex items-center justify-center">
                    <img
                      src={URL.createObjectURL(item.file)}
                      alt={item.file.name}
                      className="w-full h-full object-cover"
                    />
                  </div>
                </div>

                {/* Message Input and Remove Button */}
                <div className="flex-1 space-y-2">
                  <div className="flex items-center justify-between">
                    <span className="text-sm font-medium text-muted-foreground">
                      {item.file.name}
                    </span>
                    <Button
                      variant="ghost"
                      size="sm"
                      className="h-6 w-6 p-0 text-muted-foreground hover:text-destructive"
                      onClick={() => removeImage(index)}
                      disabled={isSending}
                    >
                      <X className="w-3 h-3" />
                    </Button>
                  </div>

                  <Textarea
                    value={item.message}
                    onChange={(e) => handleMessageChange(index, e.target.value)}
                    placeholder="Add a message for this image..."
                    className="min-h-[60px] resize-none text-sm"
                    disabled={isSending}
                    rows={2}
                  />
                </div>
              </div>
            </div>
          ))}
        </div>

        {/* Add More Images Button */}
        <div className="flex justify-center py-2">
          <input
            ref={addMoreFileInputRef}
            type="file"
            multiple
            accept="image/*"
            onChange={handleAddMoreImages}
            className="hidden"
          />
          <Button
            variant="outline"
            onClick={() => addMoreFileInputRef.current?.click()}
            disabled={isSending}
            className="flex items-center gap-2"
          >
            <ImageIcon className="w-4 h-4" />
            {tr("Add More Images")}
          </Button>
        </div>

        <DialogFooter className="flex items-center justify-between">
          <div className="text-sm text-muted-foreground">
            {imageMessages.length} {tr("image")}{imageMessages.length > 1 ? 's' : ''} {tr("ready to send")}
          </div>

          <div className="flex gap-2">
            <Button
              variant="outline"
              onClick={handleClose}
              disabled={isSending}
            >
              {tr("Cancel")}
            </Button>
            <Button
              onClick={handleSend}
              disabled={isSending || !isConversationAssignedToMe}
              className="min-w-[100px]"
            >
              {isSending ? (
                <>
                  <div className="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin mr-2" />
                  {tr("Sending...")}
                </>
              ) : (
                <>
                  <Send className="w-4 h-4 mr-2" />
                  {tr("Send All")}
                </>
              )}
            </Button>
          </div>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};