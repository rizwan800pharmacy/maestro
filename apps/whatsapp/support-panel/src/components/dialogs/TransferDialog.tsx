import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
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
import { ArrowRightLeft, Users, CheckCircle, XCircle } from 'lucide-react';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { fetchDepartments } from '@/redux/actions/departmentActions';
import { fetchAllAgents } from '@/redux/actions/agentActions';
import { transferConversation } from '@/redux/actions/conversationActions';
import { useToast } from '@/hooks/use-toast';

const transferReasons = [
  'Escalation required',
  'Language preference',
  'Specialist knowledge needed',
  'Agent unavailable',
  'Customer request',
  'Other'
];

interface TransferDialogProps {
  open: boolean;
  onClose: () => void;
  conversationId: number;
  customerName: string;
  currentDepartmentId?: number;
}

export const TransferDialog = ({ open, onClose, conversationId, customerName, currentDepartmentId }: TransferDialogProps) => {
  const dispatch = useAppDispatch();
  const { departments, loading: departmentsLoading } = useAppSelector(state => state.departments);
  const { agents, loading: agentsLoading } = useAppSelector(state => state.agents);
  const { toast } = useToast();

  const [selectedDepartment, setSelectedDepartment] = useState<string>('');
  const [selectedReason, setSelectedReason] = useState<string>('');
  const [note, setNote] = useState('');

  // Reset state when dialog opens
  useEffect(() => {
    if (open) {
      setSelectedDepartment('');
      setSelectedReason('');
      setNote('');
    }
  }, [open]);

  // Load departments when dialog opens (agents are loaded globally)
  useEffect(() => {
    if (open && departments.length === 0) {
      dispatch(fetchDepartments());
    }
  }, [open, dispatch, departments.length]);

  const handleTransfer = async () => {
    if (selectedDepartment && selectedReason) {
      try {
        await dispatch(transferConversation(conversationId, parseInt(selectedDepartment), selectedReason, note));
        toast({
          title: "Transfer Successful",
          description: "Conversation has been transferred to the selected department.",
          icon: <CheckCircle className="h-5 w-5 text-blue-600" />,
          className: "bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 border-blue-200 dark:border-blue-700"
        });
        setSelectedDepartment('');
        setSelectedReason('');
        setNote('');
        onClose();
      } catch (error) {
        toast({
          title: "Transfer Failed",
          description: "Failed to transfer conversation. Please try again.",
          icon: <XCircle className="h-5 w-5 text-red-600" />,
          variant: "destructive"
        });
      }
    }
  };

  // Handle dialog close
  const handleClose = () => {
    onClose();
  };

  return (
    <Dialog open={open} onOpenChange={handleClose}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <ArrowRightLeft className="w-5 h-5" />
            {tr("Transfer Conversation")}
          </DialogTitle>
          <DialogDescription>
            Transfer the conversation with {customerName} to another queue
          </DialogDescription>
        </DialogHeader>
        
        <div className="space-y-4">
          <div>
            <Label className="text-sm font-medium">Transfer to Department</Label>
            <Select value={selectedDepartment} onValueChange={setSelectedDepartment} disabled={departmentsLoading}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder={departmentsLoading ? "Loading departments..." : "Select destination department"}>
                  {selectedDepartment && (() => {
                    const selectedDept = departments.find(d => d.id.toString() === selectedDepartment);
                    if (!selectedDept) return null;
                    const onlineAgents = agents.filter(
                      (agent) => Number(agent.department_id) === Number(selectedDept.id) && agent.status === 'online'
                    ).length;
                    return (
                      <div className="flex items-center justify-between w-full min-w-[280px] pr-2">
                        <span className="flex-1 text-left">{selectedDept.name}</span>
                        <Badge
                          variant="outline"
                          className={`text-xs flex-shrink-0 ml-2 ${
                            onlineAgents === 0 ? 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700' : 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 border-green-200 dark:border-green-800/50'
                          }`}
                        >
                          {onlineAgents} {tr("online agents")}
                        </Badge>
                      </div>
                    );
                  })()}
                </SelectValue>
              </SelectTrigger>
              <SelectContent>
                {departments
                  .filter((department) => department.id !== currentDepartmentId)
                  .map((department) => {
                    const onlineAgents = agents.filter(
                      (agent) => Number(agent.department_id) === Number(department.id) && agent.status === 'online'
                    ).length;

                    return (
                      <SelectItem
                        key={department.id}
                        value={department.id.toString()}
                        disabled={onlineAgents === 0}
                        className="relative pr-3"
                      >
                        <div className="flex items-center justify-between w-full min-w-[320px]">
                          <span className={`flex-1 ${onlineAgents === 0 ? 'text-muted-foreground' : ''}`}>
                            {department.name}
                          </span>
                          <Badge
                            variant="outline"
                            className={`text-xs flex-shrink-0 ml-2 ${
                              onlineAgents === 0 ? 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700' : 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 border-green-200 dark:border-green-800/50'
                            }`}
                          >
                            {onlineAgents} {tr("online agents")}
                          </Badge>
                        </div>
                      </SelectItem>
                    );
                  })}
              </SelectContent>
            </Select>
          </div>

          <div>
            <Label className="text-sm font-medium">Transfer Reason</Label>
            <Select value={selectedReason} onValueChange={setSelectedReason}>
              <SelectTrigger className="mt-2">
                <SelectValue placeholder="Select reason for transfer" />
              </SelectTrigger>
              <SelectContent>
                {transferReasons.map((reason) => (
                  <SelectItem key={reason} value={reason}>
                    {reason}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <div>
            <Label htmlFor="transfer-note" className="text-sm font-medium">
              Transfer Note
            </Label>
            <Textarea
              id="transfer-note"
              placeholder="Add context for the receiving agent..."
              value={note}
              onChange={(e) => setNote(e.target.value)}
              className="mt-2"
              rows={3}
            />
          </div>
        </div>

        <DialogFooter className="flex-row gap-2">
          <Button variant="outline" onClick={onClose}>
            {tr("Cancel")}
          </Button>
          <Button
            onClick={handleTransfer}
            disabled={
              !selectedDepartment ||
              !selectedReason ||
              departmentsLoading ||
              agentsLoading ||
              (() => {
                const selectedDept = departments.find(d => d.id.toString() === selectedDepartment);
                if (!selectedDept) return true;
                const onlineAgents = agents.filter(
                  (agent) => Number(agent.department_id) === Number(selectedDept.id) && agent.status === 'online'
                ).length;
                return onlineAgents === 0;
              })()
            }
            className="bg-primary hover:bg-primary-dark"
          >
            {tr("Transfer Conversation")}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};

