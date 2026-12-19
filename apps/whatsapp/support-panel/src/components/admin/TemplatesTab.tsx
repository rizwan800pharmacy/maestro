import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { useToast } from '@/hooks/use-toast';
import { useAuth } from '../../contexts/AuthContext';
import { CheckCircle, XCircle, Trash2, RefreshCw, X, Eye, Edit } from 'lucide-react';
import { CreateTemplateModal } from './modals/CreateTemplateModal';
import DeleteTemplateModal from './modals/DeleteTemplateModal';

function TemplatesTab() {
  const [templates, setTemplates] = useState([]);
  const [form, setForm] = useState({
    name: '',
    language: 'en',
    category: 'UTILITY',
    body_text: '',
    header_text: '',
    header_type: ''
  });
  const [showDeleteDialog, setShowDeleteDialog] = useState(false);
  const [templateToDelete, setTemplateToDelete] = useState<any>(null);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showEditModal, setShowEditModal] = useState(false);
  const [editingTemplate, setEditingTemplate] = useState<any>(null);
  const [isSyncing, setIsSyncing] = useState(false);
  const { toast } = useToast();
  const { user } = useAuth();
  const normalizeStatus = (status?: string) => (status || '').toString().trim().toLowerCase();
  const extractRejectedReason = (metaResponse: any): string | null => {
    if (!metaResponse) return null;

    const raw = metaResponse.rejected_reason
      ?? metaResponse.rejection_reason
      ?? metaResponse.reason
      ?? metaResponse?.error?.error_user_msg
      ?? metaResponse?.error?.message;

    if (!raw) return null;
    if (typeof raw === 'string') return raw;
    if (typeof raw === 'object') {
      if (typeof raw.reason === 'string') return raw.reason;
      if (typeof raw.message === 'string') return raw.message;
      return JSON.stringify(raw);
    }
    return String(raw);
  };

  const loadTemplates = async () => {
    try {
      const response = await adminApi.listTemplates();
      const data = response.data?.data || response.data || [];
      
      setTemplates(Array.isArray(data) ? data : []);
    } catch (error) {
      
      toast({
        title: "Error",
        description: "Failed to load templates",
        variant: "destructive"
      });
      setTemplates([]);
    }
  };

  useEffect(() => {
    loadTemplates();
  }, []);

  const handleCreate = async () => {
    try {
      await adminApi.createTemplate(form);
      setForm({
        name: '',
        language: 'en',
        category: 'UTILITY',
        body_text: '',
        header_text: '',
        header_type: ''
      });
      loadTemplates();
      toast({
        title: "🎉 Template Created!",
        description: `"${form.name}" template has been created successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      toast({
        title: "Error",
        description: "Failed to create template",
        variant: "destructive"
      });
    }
  };

  const handleSubmit = async (id: number) => {
    try {
      await adminApi.submitTemplate(id);
      loadTemplates();
      toast({
        title: "🎉 Template Submitted!",
        description: "Your template has been submitted for WhatsApp approval",
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      const description =
        (error as any)?.response?.data?.message ||
        (error as any)?.response?.data?.meta_response?.error?.error_user_msg ||
        "Failed to submit template for approval";
      toast({
        title: "❌ Submission Failed",
        description,
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleRefreshTemplate = async (id: number) => {
    try {
      const response = await adminApi.refreshTemplate(id);
      await loadTemplates();
      const rejectedReason = extractRejectedReason(response?.data?.meta_response);
      toast({
        title: "✅ Status Refreshed",
        description: rejectedReason
          ? `Template status synced. Rejection reason: ${rejectedReason}`
          : "Template status synced from Meta",
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      const description =
        (error as any)?.response?.data?.message ||
        "Failed to refresh template status";
      toast({
        title: "❌ Refresh Failed",
        description,
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteClick = (template: any) => {
    setTemplateToDelete(template);
    setShowDeleteDialog(true);
  };

  const handleDeleteConfirm = async () => {
    if (!templateToDelete) return;

    try {
      await adminApi.deleteTemplate(templateToDelete.id);
      loadTemplates();
      toast({
        title: "🗑️ Template Deleted",
        description: `"${templateToDelete.name}" has been permanently deleted`,
        icon: React.createElement(Trash2, { className: "h-5 w-5 text-red-600" }),
        className: "border-red-200 bg-red-50 text-red-800"
      });
      setShowDeleteDialog(false);
      setTemplateToDelete(null);
    } catch (error) {
      
      toast({
        title: "❌ Delete Failed",
        description: "Failed to delete template",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteCancel = () => {
    setShowDeleteDialog(false);
    setTemplateToDelete(null);
  };

  const handleCreateTemplate = async (templateData: any) => {
    try {
      await adminApi.createTemplate(templateData);
      loadTemplates();
      toast({
        title: "🎉 Template Created!",
        description: `"${templateData.name}" template has been created successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      toast({
        title: "Error",
        description: "Failed to create template",
        variant: "destructive"
      });
    }
  };

  const handleEditClick = (template: any) => {
    setEditingTemplate(template);
    setShowEditModal(true);
  };

  const handleEditTemplate = async (templateData: any) => {
    try {
      await adminApi.updateTemplate(editingTemplate.id, templateData);
      loadTemplates();
      setShowEditModal(false);
      setEditingTemplate(null);
      toast({
        title: "✨ Template Updated!",
        description: `"${templateData.name}" template has been updated successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800"
      });
    } catch (error) {
      toast({
        title: "Error",
        description: "Failed to update template",
        variant: "destructive"
      });
    }
  };

  const handleSyncTemplates = async () => {
    setIsSyncing(true);
    try {
      const response = await adminApi.syncTemplates();
      const syncedTemplates = response.data?.data || response.data || [];
      const syncedCount = Array.isArray(syncedTemplates) ? syncedTemplates.length : 0;

      // Reload templates to show any updates
      await loadTemplates();

      toast({
        title: "🔄 Templates Synced!",
        description: `Successfully synced ${syncedCount} templates from the server`,
        icon: React.createElement(RefreshCw, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800"
      });
    } catch (error) {
      
      toast({
        title: "❌ Sync Failed",
        description: "Failed to sync templates from the server",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    } finally {
      setIsSyncing(false);
    }
  };

  const isTruthyFlag = (value: unknown) => {
    if (typeof value === 'boolean') return value;
    if (typeof value === 'number') return value === 1;
    if (typeof value === 'string') {
      const normalized = value.trim().toLowerCase();
      return normalized === '1' || normalized === 'true' || normalized === 'yes';
    }
    return false;
  };
  const isSuperAdmin = isTruthyFlag((user as any)?.is_super_admin);
  const isAdmin = isTruthyFlag((user as any)?.is_admin);
  const canManageTemplates = isSuperAdmin || isAdmin;

  return (
    <div className="space-y-6">
      {/* Action Buttons */}
      {canManageTemplates && (
        <div className="flex justify-between items-center">
          <Button
            onClick={handleSyncTemplates}
            disabled={isSyncing}
            className="bg-green-600 hover:bg-green-700 flex items-center gap-2"
          >
            {isSyncing ? (
              <>
                <div className="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                Syncing...
              </>
            ) : (
              <>
                🔄 Sync Templates
              </>
            )}
          </Button>
          <Button onClick={() => setShowCreateModal(true)} className="bg-blue-600 hover:bg-blue-700">
            Create Template
          </Button>
        </div>
      )}

      {/* Templates Table */}
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>ID</TableHead>
            <TableHead>{tr("Name")}</TableHead>
            <TableHead>{tr("Language")}</TableHead>
            <TableHead>{tr("Category")}</TableHead>
            <TableHead>{tr("Status")}</TableHead>
            <TableHead>Meta ID</TableHead>
            <TableHead>{tr("Actions")}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {templates.map((template: any) => {
            // Calculate unmapped parameters for this template
            const bodyText = template.body_text || template.template || '';
            const detectedParams = bodyText.match(/\{\{(\d+)\}\}/g);
            const paramNumbers = detectedParams ? [...new Set(detectedParams.map(match => parseInt(match.replace(/[{}]/g, ''))))].sort((a: number, b: number) => a - b) : [];
            const inputMap = template.input_map || [];
            const unmappedCount = paramNumbers.filter((paramNum: number) => !inputMap[paramNum - 1] || inputMap[paramNum - 1] === '').length;
            const status = normalizeStatus(template.status);
            const rejectedReason = status === 'rejected' ? extractRejectedReason(template.core_json) : null;

            return (
              <TableRow key={template.id}>
                <TableCell>{template.id}</TableCell>
                <TableCell>
                  <div className="flex items-center gap-2">
                    {template.name}
                    {unmappedCount > 0 && (
                      <Badge variant="destructive" className="text-xs">
                        ⚠️ {unmappedCount} unmapped
                      </Badge>
                    )}
                  </div>
                </TableCell>
                <TableCell>{template.language}</TableCell>
                <TableCell>{template.category}</TableCell>
                <TableCell>
                  <div className="space-y-1">
                    <Badge variant={status === 'approved' ? 'default' : 'secondary'}>
                      {template.status}
                    </Badge>
                    {rejectedReason && (
                      <div className="text-xs text-red-600 max-w-[320px] truncate" title={rejectedReason}>
                        {rejectedReason}
                      </div>
                    )}
                  </div>
                </TableCell>
                <TableCell>{template.meta_id || '-'}</TableCell>
                <TableCell>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="ghost"
                      className="h-8 w-8 p-0 text-slate-600 hover:bg-slate-100 hover:text-slate-800"
                      onClick={() => handleEditClick(template)}
                      title={isSuperAdmin ? 'Edit Template' : 'View Template'}
                    >
                      {isSuperAdmin ? <Edit className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </Button>
                    {canManageTemplates && (
                      <>
                        {status === 'draft' && (
                          <Button size="sm" variant="outline" className="h-8 px-2 text-xs" onClick={() => handleSubmit(template.id)}>
                            Submit
                          </Button>
                        )}
                        {(status === 'pending' || status === 'rejected') && (
                          <Button size="sm" variant="outline" className="h-8 px-2 text-xs" onClick={() => handleRefreshTemplate(template.id)}>
                            Refresh Status
                          </Button>
                        )}
                        {isSuperAdmin && (
                          <Button
                            size="sm"
                            variant="ghost"
                            className="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700"
                            onClick={() => handleDeleteClick(template)}
                            title={tr("Delete Template")}
                          >
                            <X className="h-4 w-4" />
                          </Button>
                        )}
                      </>
                    )}
                  </div>
                </TableCell>
              </TableRow>
            );
          })}
        </TableBody>
      </Table>

      {/* Create Template Modal */}
      {showCreateModal && (
        <CreateTemplateModal
          isOpen={showCreateModal}
          onClose={() => setShowCreateModal(false)}
          onCreateTemplate={handleCreateTemplate}
        />
      )}

      {/* Edit Template Modal */}
      {showEditModal && editingTemplate && (
        <CreateTemplateModal
          isOpen={showEditModal}
          onClose={() => {
            setShowEditModal(false);
            setEditingTemplate(null);
          }}
          onCreateTemplate={handleEditTemplate}
          editingTemplate={editingTemplate}
          isViewOnly={!isSuperAdmin}
        />
      )}

      <DeleteTemplateModal
        isOpen={showDeleteDialog}
        onClose={handleDeleteCancel}
        onConfirm={handleDeleteConfirm}
        template={templateToDelete}
      />

    </div>
  );
}

export default TemplatesTab;
