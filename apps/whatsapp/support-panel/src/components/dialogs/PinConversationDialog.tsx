import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Pin } from 'lucide-react';
import { useToast } from '@/hooks/use-toast';

interface PinConversationDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  onPin: (duration: number) => Promise<void>;
  customerName: string;
}

export const PinConversationDialog = ({ open, onOpenChange, onPin, customerName }: PinConversationDialogProps) => {
  const [duration, setDuration] = useState<string>('');
  const { toast } = useToast();

  const handlePin = async () => {
    if (duration) {
      try {
        await onPin(parseFloat(duration));
        setDuration('');
        onOpenChange(false);
      } catch (error) {
        toast({
          title: 'Pin Failed',
          description: error?.message || 'Could not pin conversation.',
          variant: 'destructive',
        });
      }
    }
  };

  const handleCancel = () => {
    setDuration('');
    onOpenChange(false);
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <Pin className="w-4 h-4" />
            {tr("Pin Conversation")}
          </DialogTitle>
        </DialogHeader>
        
        <div className="space-y-4">
          <div className="bg-muted/50 rounded-lg p-3">
            <p className="text-sm text-muted-foreground mb-1">Conversation to pin:</p>
            <p className="text-sm font-medium">{customerName}</p>
          </div>

          <div>
            <Label className="text-sm font-medium">{tr("Pin Duration *")}</Label>
            <Select value={duration} onValueChange={setDuration}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder="Select how long to keep conversation pinned" />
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
              Conversation will automatically unpin after the selected duration and appear at the top of the list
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
            {tr("Pin Conversation")}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};
