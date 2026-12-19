import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Clock, Play } from 'lucide-react';

const onHoldReasons = [
  'Waiting for customer response',
  'Escalated to supervisor',
  'Technical issue investigation',
  'Order processing delay',
  'Prescription verification',
  'Insurance approval pending',
  'Delivery scheduling',
  'Follow-up required',
  'Other'
];

const removeFromHoldReasons = [
  'Customer responded',
  'Issue resolved',
  'Information received',
  'Supervisor decision made',
  'Technical issue fixed',
  'Order processed',
  'Prescription verified',
  'Insurance approved',
  'Delivery scheduled',
  'Follow-up completed',
  'Other'
];

interface OnHoldDialogProps {
  open: boolean;
  onClose: () => void;
  onHoldAction: (action: 'put' | 'remove', reason: string, details?: string) => void;
  customerName: string;
  isCurrentlyOnHold: boolean;
}

export const OnHoldDialog = ({ open, onClose, onHoldAction, customerName, isCurrentlyOnHold }: OnHoldDialogProps) => {
  const [reason, setReason] = useState<string>('');
  const [additionalDetails, setAdditionalDetails] = useState('');

  const handleAction = (action: 'put' | 'remove') => {
    if (reason) {
      onHoldAction(action, reason, additionalDetails || undefined);
      setReason('');
      setAdditionalDetails('');
      onClose();
    }
  };

  return (
    <Dialog open={open} onOpenChange={onClose}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2 text-primary">
            <Clock className="w-5 h-5" />
            {isCurrentlyOnHold ? 'Remove from Hold' : 'Put Conversation on Hold'}
          </DialogTitle>
          <DialogDescription>
            {isCurrentlyOnHold
              ? `Remove the conversation with ${customerName} from hold`
              : `Put the conversation with ${customerName} on hold`
            }
          </DialogDescription>
        </DialogHeader>

        <div className="space-y-4">
          <div>
            <Label className="text-sm font-medium">Reason *</Label>
            <Select value={reason} onValueChange={setReason}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder="Select reason" />
              </SelectTrigger>
              <SelectContent>
                {(isCurrentlyOnHold ? removeFromHoldReasons : onHoldReasons).map((reasonOption) => (
                  <SelectItem key={reasonOption} value={reasonOption}>
                    {reasonOption}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <div>
            <Label htmlFor="hold-details" className="text-sm font-medium">
              Additional Details (Optional)
            </Label>
            <Textarea
              id="hold-details"
              placeholder="Provide additional context..."
              value={additionalDetails}
              onChange={(e) => setAdditionalDetails(e.target.value)}
              className="mt-2"
              rows={3}
            />
            <p className="text-xs text-muted-foreground mt-1">
              This will be sent in the payload as the reason
            </p>
          </div>
        </div>

        <DialogFooter className="flex-row gap-2">
          <Button variant="outline" onClick={onClose}>
            {tr("Cancel")}
          </Button>
          <Button
            onClick={() => handleAction(isCurrentlyOnHold ? 'remove' : 'put')}
            disabled={!reason}
            className={isCurrentlyOnHold ? "bg-success dark:bg-green-600 hover:bg-success/90 dark:hover:bg-green-500" : "bg-warning dark:bg-yellow-600 hover:bg-warning/90 dark:hover:bg-yellow-500"}
          >
            {isCurrentlyOnHold ? (
              <>
                <Play className="w-4 h-4 mr-1" />
                Remove from Hold
              </>
            ) : (
              <>
                <Clock className="w-4 h-4 mr-1" />
                Put on Hold
              </>
            )}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};