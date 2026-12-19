import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Pin } from 'lucide-react';
import { useToast } from '@/hooks/use-toast';

interface PinMessageDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  onPin: (duration: number) => void;
  messageContent: string;
  hasExistingPinnedMessage?: boolean;
  existingPinnedMessage?: {
    content: string;
    pinnedBy: string;
    agent?: string;
  };
}

export const PinMessageDialog = ({ open, onOpenChange, onPin, messageContent, hasExistingPinnedMessage = false, existingPinnedMessage }: PinMessageDialogProps) => {
  const [duration, setDuration] = useState<string>('');
  const { toast } = useToast();

  const handlePin = async () => {
    if (duration) {
      try {
        const result = await onPin(parseFloat(duration));
        if (result?.success) {
          toast({
            title: "Message pinned",
            description: "Message has been successfully pinned.",
            className: "bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 border-blue-200 dark:border-blue-800"
          });
        } else {
          toast({
            title: "Failed to pin message",
            description: "Could not pin the message. Please try again.",
            variant: "destructive",
          });
        }
      } catch (error) {
        toast({
          title: "Failed to pin message",
          description: "Could not pin the message. Please try again.",
          variant: "destructive",
        });
      }
      setDuration('');
      onOpenChange(false);
    }
  };

  const handleCancel = () => {
    setDuration('');
    onOpenChange(false);
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <Pin className="w-4 h-4" />
            {tr("Pin Message")}
          </DialogTitle>
        </DialogHeader>

        <div className="space-y-4">
          {hasExistingPinnedMessage && existingPinnedMessage && (
            <div className="space-y-3">
              <div className="text-sm font-medium text-amber-600 dark:text-amber-400">⚠️ This will replace the current pinned message:</div>

              {/* Current pinned message - styled like in chat */}
              <div className="bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 rounded-lg p-3">
                <div className="flex items-center gap-1 mb-2 text-xs text-amber-700 dark:text-amber-300">
                  <span>📌 Currently pinned by {existingPinnedMessage.pinnedBy || existingPinnedMessage.agent || 'Agent'}</span>
                </div>
                <p className="text-sm text-amber-900 dark:text-amber-100 line-clamp-3">{existingPinnedMessage.content}</p>
              </div>

              <div className="text-sm font-medium text-primary">⬇️ With this new message:</div>
            </div>
          )}

          {/* New message to pin - styled like in chat */}
          <div className="bg-primary/5 border border-primary/20 rounded-lg p-3">
            <div className="flex items-center gap-1 mb-2 text-xs text-primary">
              <span>📌 New message to pin</span>
            </div>
            <p className="text-sm text-foreground line-clamp-3">{messageContent}</p>
          </div>

          <div>
            <Label className="text-sm font-medium">{tr("Pin Duration *")}</Label>
            <Select value={duration} onValueChange={setDuration}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder="Select how long to keep message pinned" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="0.5">{tr("30 minutes")}</SelectItem>
                <SelectItem value="1">{tr("1 hour")}</SelectItem>
                <SelectItem value="2">{tr("2 hours")}</SelectItem>
                <SelectItem value="4">{tr("4 hours")}</SelectItem>
                <SelectItem value="8">{tr("8 hours")}</SelectItem>
                <SelectItem value="24">{tr("24 hours")}</SelectItem>
                <SelectItem value="168">{tr("1 week")}</SelectItem>
              </SelectContent>
            </Select>
            <p className="text-xs text-muted-foreground mt-1">
              Message will automatically unpin after the selected duration
            </p>
          </div>
        </div>

        <DialogFooter className="flex-row gap-2 pt-4">
          <Button
            variant="outline"
            onClick={handleCancel}
          >
            {tr("Cancel")}
          </Button>
          <Button
            onClick={handlePin}
            disabled={!duration}
            className="bg-primary hover:bg-primary/90"
          >
            {hasExistingPinnedMessage ? 'Pin & Replace' : 'Pin Message'}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};
