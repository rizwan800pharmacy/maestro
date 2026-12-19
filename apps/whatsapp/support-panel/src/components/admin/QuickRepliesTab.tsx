import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useToast } from '@/hooks/use-toast';
import { CheckCircle, XCircle, Trash2, X, Edit } from 'lucide-react';
import CreateQuickReplyModal from './modals/CreateQuickReplyModal';
import UpdateQuickReplyModal from './modals/UpdateQuickReplyModal';
import DeleteQuickReplyModal from './modals/DeleteQuickReplyModal';

function QuickRepliesTab() {
  const [quickReplies, setQuickReplies] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showUpdateModal, setShowUpdateModal] = useState(false);
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [editingReply, setEditingReply] = useState<any>(null);
  const [deletingReply, setDeletingReply] = useState<any>(null);
  const [form, setForm] = useState({
    title: '',
    content: '',
    department_id: ''
  });
  const [filterDept, setFilterDept] = useState('all');
  const { toast } = useToast();

  const loadData = async () => {
    try {
      const [repliesResponse, deptsResponse] = await Promise.all([
        adminApi.listQuickReplies(filterDept === 'all' ? undefined : parseInt(filterDept)),
        adminApi.listDepts()
      ]);
      const repliesData = repliesResponse.data?.data || repliesResponse.data || [];
      const deptsData = deptsResponse.data?.data || deptsResponse.data || [];
      
      
      setQuickReplies(Array.isArray(repliesData) ? repliesData : []);
      setDepartments(Array.isArray(deptsData) ? deptsData : []);
    } catch (error) {
      
      toast({
        title: "Error",
        description: "Failed to load data",
        variant: "destructive"
      });
      setQuickReplies([]);
      setDepartments([]);
    }
  };

  useEffect(() => {
    loadData();
  }, [filterDept]);

  const handleCreateClick = () => {
    setForm({
      title: '',
      content: '',
      department_id: ''
    });
    setShowCreateModal(true);
  };

  const handleCreateSubmit = async () => {
    if (!form.title.trim() || !form.content.trim()) return;
    try {
      await adminApi.createQuickReply({
        title: form.title.trim(),
        content: form.content.trim(),
        department_id: form.department_id && form.department_id !== 'global' ? parseInt(form.department_id) : null
      });
      setShowCreateModal(false);
      loadData();
      toast({
        title: "🎉 Quick Reply Created!",
        description: `"${form.title}" has been created successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300"
      });
    } catch (error) {
      
      toast({
        title: "❌ Creation Failed",
        description: "Failed to create quick reply",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleUpdateClick = (reply: any) => {
    setEditingReply(reply);
    setForm({
      title: reply.title,
      content: reply.content,
      department_id: reply.department_id ? reply.department_id.toString() : ''
    });
    setShowUpdateModal(true);
  };

  const handleUpdateSubmit = async () => {
    if (!editingReply || !form.title.trim() || !form.content.trim()) return;
    try {
      await adminApi.updateQuickReply(editingReply.id, {
        title: form.title.trim(),
        content: form.content.trim(),
        department_id: form.department_id && form.department_id !== 'global' ? parseInt(form.department_id) : null
      });
      setShowUpdateModal(false);
      setEditingReply(null);
      loadData();
      toast({
        title: "✨ Quick Reply Updated!",
        description: `"${form.title}" has been updated successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
      });
    } catch (error) {
      
      toast({
        title: "❌ Update Failed",
        description: "Failed to update quick reply",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteClick = (reply: any) => {
    setDeletingReply(reply);
    setShowDeleteModal(true);
  };

  const handleDeleteConfirm = async () => {
    if (!deletingReply) return;
    try {
      await adminApi.deleteQuickReply(deletingReply.id);
      loadData();
      toast({
        title: "🗑️ Quick Reply Deleted",
        description: `"${deletingReply.title}" has been permanently deleted`,
        icon: React.createElement(Trash2, { className: "h-5 w-5 text-red-600" }),
        className: "border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300"
      });
      setShowDeleteModal(false);
      setDeletingReply(null);
    } catch (error) {
      
      toast({
        title: "❌ Delete Failed",
        description: "Failed to delete quick reply",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteCancel = () => {
    setShowDeleteModal(false);
    setDeletingReply(null);
  };

  return (
    <div className="space-y-6">
      <div className="flex gap-4">
        <Button onClick={handleCreateClick} className="bg-green-600 dark:bg-green-600 hover:bg-green-700 dark:hover:bg-green-500">
          ➕ Create Quick Reply
        </Button>
      </div>

      {/* Filter */}
      <div className="flex gap-4">
        <Select value={filterDept} onValueChange={setFilterDept}>
          <SelectTrigger className="max-w-sm">
            <SelectValue placeholder="Filter by department" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">{tr("All Departments")}</SelectItem>
            {departments.map((dept: any) => (
              <SelectItem key={dept.id} value={dept.id.toString()}>
                {dept.name}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </div>

      {/* Quick Replies Table */}
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>ID</TableHead>
            <TableHead>{tr("Title")}</TableHead>
            <TableHead>Content</TableHead>
            <TableHead>{tr("Department")}</TableHead>
            <TableHead>{tr("Actions")}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {quickReplies.map((qr: any) => (
            <TableRow key={qr.id}>
              <TableCell>{qr.id}</TableCell>
              <TableCell>{qr.title}</TableCell>
              <TableCell className="max-w-xs truncate">{qr.content}</TableCell>
              <TableCell>
                {qr.department_id ?
                  departments.find((d: any) => d.id === qr.department_id)?.name :
                  'Global'
                }
              </TableCell>
              <TableCell>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="ghost"
                    className="h-8 w-8 p-0 text-slate-600 hover:bg-slate-100 hover:text-slate-800"
                    onClick={() => handleUpdateClick(qr)}
                    title="Edit Quick Reply"
                  >
                    <Edit className="h-4 w-4" />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    className="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700"
                    onClick={() => handleDeleteClick(qr)}
                    title={tr("Delete Quick Reply")}
                  >
                    <X className="h-4 w-4" />
                  </Button>
                </div>
              </TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>

      <CreateQuickReplyModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        form={form}
        setForm={setForm}
        departments={departments}
        onSubmit={handleCreateSubmit}
      />

      <UpdateQuickReplyModal
        isOpen={showUpdateModal}
        onClose={() => {
          setShowUpdateModal(false);
          setEditingReply(null);
        }}
        form={form}
        setForm={setForm}
        departments={departments}
        onSubmit={handleUpdateSubmit}
      />

      <DeleteQuickReplyModal
        isOpen={showDeleteModal}
        onClose={handleDeleteCancel}
        onConfirm={handleDeleteConfirm}
        reply={deletingReply}
        departments={departments}
      />
    </div>
  );
}

export default QuickRepliesTab;
