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
import { CheckCircle } from 'lucide-react';

const resolutionCodes = [
  'Issue resolved',
  'Information provided',
  'Order processed',
  'Prescription approved',
  'Insurance claim processed',
  'Delivery completed',
  'Refund processed',
  'Customer satisfied',
  'Transferred to specialist',
  'Escalated to supervisor'
];

interface ResolveDialogProps {
  open: boolean;
  onClose: () => void;
  onResolve: (code: string, summary: string) => void;
  customerName: string;
}

export const ResolveDialog = ({ open, onClose, onResolve, customerName }: ResolveDialogProps) => {
  const [resolutionCode, setResolutionCode] = useState<string>('');
  const [summary, setSummary] = useState('');

  const handleResolve = () => {
    if (resolutionCode) {
      onResolve(resolutionCode, summary);
      setResolutionCode('');
      setSummary('');
      onClose();
    }
  };

  return (
    <Dialog open={open} onOpenChange={onClose}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2 text-success dark:text-green-400">
            <CheckCircle className="w-5 h-5" />
            {tr("Resolve Conversation")}
          </DialogTitle>
          <DialogDescription>
            Mark the conversation with {customerName} as resolved
          </DialogDescription>
        </DialogHeader>
        
        <div className="space-y-4">
          <div>
            <Label className="text-sm font-medium">Resolution Code *</Label>
            <Select value={resolutionCode} onValueChange={setResolutionCode}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder="Select resolution reason" />
              </SelectTrigger>
              <SelectContent>
                {resolutionCodes.map((code) => (
                  <SelectItem key={code} value={code}>
                    {code}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <div>
            <Label htmlFor="resolution-summary" className="text-sm font-medium">
              Resolution Summary (Optional)
            </Label>
            <Textarea
              id="resolution-summary"
              placeholder="Optionally describe how the issue was resolved..."
              value={summary}
              onChange={(e) => setSummary(e.target.value)}
              className="mt-2"
              rows={4}
            />
            <p className="text-xs text-muted-foreground mt-1">
              This summary will be saved to the customer's interaction history if provided
            </p>
          </div>
        </div>

        <DialogFooter className="flex-row gap-2">
          <Button variant="outline" onClick={onClose}>
            {tr("Cancel")}
          </Button>
          <Button 
            onClick={handleResolve} 
            disabled={!resolutionCode}
            className="bg-success dark:bg-green-600 hover:bg-success/90 dark:hover:bg-green-500 text-success-foreground dark:text-white"
          >
            {tr("Resolve Conversation")}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};
