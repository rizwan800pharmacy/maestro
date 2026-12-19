import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { useToast } from '@/hooks/use-toast';
import { CheckCircle, XCircle, Trash2, X, Edit } from 'lucide-react';
import CreateDepartmentModal from './modals/CreateDepartmentModal';
import UpdateDepartmentModal from './modals/UpdateDepartmentModal';
import DeleteDepartmentModal from './modals/DeleteDepartmentModal';

const defaultWorkingHours = () => ({
  mon: [{ start: '08:00', end: '22:00' }], tue: [{ start: '08:00', end: '22:00' }],
  wed: [{ start: '08:00', end: '22:00' }], thu: [{ start: '08:00', end: '22:00' }],
  fri: [{ start: '08:00', end: '22:00' }], sat: [{ start: '08:00', end: '22:00' }],
  sun: [{ start: '10:00', end: '16:00' }],
});

function DepartmentsTab() {
  const [departments, setDepartments] = useState([]);
  const [logistiAgents, setLogistiAgents] = useState<any[]>([]);
  const [logistiWorkflows, setLogistiWorkflows] = useState<any[]>([]);
  const [showCreateDialog, setShowCreateDialog] = useState(false);
  const [showUpdateDialog, setShowUpdateDialog] = useState(false);
  const [showDeleteDialog, setShowDeleteDialog] = useState(false);
  const [editingDepartment, setEditingDepartment] = useState<any>(null);
  const [deletingDepartment, setDeletingDepartment] = useState<any>(null);
  const [formData, setFormData] = useState({
    name: '',
    description: '',
    is_active: true
    ,logisti_ai_agent_id: '', logisti_workflow_slug: '', timezone: 'Asia/Dubai', working_hours: {}
  });
  const [newDeptName, setNewDeptName] = useState('');
  const { toast } = useToast();

  const loadDepartments = async () => {
    try {
      const response = await adminApi.listDepts();
      const payload = response?.data;
      const data = Array.isArray(payload)
        ? payload
        : Array.isArray(payload?.data)
          ? payload.data
          : Array.isArray(payload?.data?.data)
            ? payload.data.data
            : Array.isArray(payload?.departments)
              ? payload.departments
              : [];

      setDepartments(data);
    } catch (error) {
      console.error('Failed to load departments', error);
      toast({
        title: "Error",
        description: "Failed to load departments",
        variant: "destructive"
      });
      setDepartments([]);
    }
  };

  useEffect(() => {
    loadDepartments();
    adminApi.listLogistiAiAgents().then((response) => setLogistiAgents(response.data?.data || response.data || [])).catch(() => setLogistiAgents([]));
    adminApi.listLogistiWorkflows().then((response) => setLogistiWorkflows(response.data?.data || response.data || [])).catch(() => setLogistiWorkflows([]));
  }, []);

  const handleCreateClick = () => {
    setFormData({
      name: '',
      description: '',
      is_active: true
      ,logisti_ai_agent_id: '', logisti_workflow_slug: '', timezone: 'Asia/Dubai', working_hours: defaultWorkingHours()
    });
    setShowCreateDialog(true);
  };

  const handleCreateSubmit = async () => {
    if (!formData.name.trim()) return;
    try {
      const name = formData.name.trim();
      const slug = name.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '');

      

      await adminApi.createDept({
        name: name,
        slug: slug,
        description: formData.description || `${name} support`,
        is_active: formData.is_active ? 1 : 0
        ,logisti_ai_agent_id: formData.logisti_ai_agent_id ? Number(formData.logisti_ai_agent_id) : null
        ,logisti_workflow_slug: formData.logisti_workflow_slug || null
        ,timezone: formData.timezone, working_hours: formData.working_hours
      });
      setShowCreateDialog(false);
      loadDepartments();
      toast({
        title: "🎉 Department Created!",
        description: `"${name}" department has been created successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-green-600" }),
        className: "border-green-200 bg-green-50 text-green-800"
      });
    } catch (error) {
      
      toast({
        title: "❌ Creation Failed",
        description: "Failed to create department",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleUpdateClick = (department: any) => {
    
    setEditingDepartment(department);
    setFormData({
      name: department.name,
      description: department.description,
      is_active: department.is_active === 1
      ,logisti_ai_agent_id: department.logisti_ai_agent_id ? String(department.logisti_ai_agent_id) : '', logisti_workflow_slug: department.logisti_workflow_slug || ''
      ,timezone: department.timezone || 'Asia/Dubai', working_hours: department.working_hours || defaultWorkingHours()
    });
    setShowUpdateDialog(true);
  };

  const handleUpdateSubmit = async () => {
    if (!editingDepartment || !formData.name.trim()) return;
    try {
      const name = formData.name.trim();
      const slug = name.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '');

      

      await adminApi.updateDept(editingDepartment.id, {
        name: name,
        slug: slug,
        description: formData.description || `${name} support`,
        is_active: formData.is_active ? 1 : 0
        ,logisti_ai_agent_id: formData.logisti_ai_agent_id ? Number(formData.logisti_ai_agent_id) : null
        ,logisti_workflow_slug: formData.logisti_workflow_slug || null
        ,timezone: formData.timezone, working_hours: formData.working_hours
      });
      setShowUpdateDialog(false);
      setEditingDepartment(null);
      loadDepartments();
      toast({
        title: "✨ Department Updated!",
        description: `"${name}" department has been updated successfully`,
        icon: React.createElement(CheckCircle, { className: "h-5 w-5 text-blue-600" }),
        className: "border-blue-200 bg-blue-50 text-blue-800"
      });
    } catch (error) {
      
      toast({
        title: "❌ Update Failed",
        description: "Failed to update department",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleUpdate = async (id: number) => {
    const newName = prompt('Enter new department name:');
    if (!newName?.trim()) return;
    try {
      const name = newName.trim();
      const slug = name.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '');

      await adminApi.updateDept(id, {
        name: name,
        slug: slug,
        description: `${name} support`
      });
      loadDepartments();
      toast({
        title: "Success",
        description: `Department updated to "${name}"`
      });
    } catch (error) {
      toast({
        title: "Error",
        description: "Failed to update department",
        variant: "destructive"
      });
    }
  };

  const handleDeleteClick = (department: any) => {
    setDeletingDepartment(department);
    setShowDeleteDialog(true);
  };

  const handleDeleteConfirm = async () => {
    if (!deletingDepartment) return;

    try {
      await adminApi.deleteDept(deletingDepartment.id);
      loadDepartments();
      toast({
        title: "🗑️ Department Deleted",
        description: `"${deletingDepartment.name}" has been permanently deleted`,
        icon: React.createElement(Trash2, { className: "h-5 w-5 text-red-600" }),
        className: "border-red-200 bg-red-50 text-red-800"
      });
      setShowDeleteDialog(false);
      setDeletingDepartment(null);
    } catch (error) {
      
      toast({
        title: "❌ Delete Failed",
        description: "Failed to delete department",
        icon: React.createElement(XCircle, { className: "h-5 w-5 text-red-600" }),
        variant: "destructive"
      });
    }
  };

  const handleDeleteCancel = () => {
    setShowDeleteDialog(false);
    setDeletingDepartment(null);
  };

  return (
    <div className="space-y-6">
      <div className="flex gap-4">
        <Button onClick={handleCreateClick} className="bg-green-600 hover:bg-green-700">
          ➕ Create Department
        </Button>
      </div>

      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>ID</TableHead>
            <TableHead>{tr("Name")}</TableHead>
            <TableHead>{tr("Description")}</TableHead>
            <TableHead>{tr("Status")}</TableHead>
            <TableHead>{tr("Actions")}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {departments.length > 0 ? (
            departments.map((dept: any) => (
              <TableRow key={dept.id}>
                <TableCell>{dept.id}</TableCell>
                <TableCell>{dept.name}</TableCell>
                <TableCell>{dept.description}</TableCell>
                <TableCell>
                  <Badge variant={dept.is_active ? 'default' : 'secondary'}>
                    {dept.is_active ? 'Active' : 'Inactive'}
                  </Badge>
                </TableCell>
                <TableCell>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="ghost"
                      className="h-8 w-8 p-0 text-slate-600 hover:bg-slate-100 hover:text-slate-800"
                      onClick={() => handleUpdateClick(dept)}
                      title="Edit Department"
                    >
                      <Edit className="h-4 w-4" />
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      className="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700"
                      onClick={() => handleDeleteClick(dept)}
                      title={tr("Delete Department")}
                    >
                      <X className="h-4 w-4" />
                    </Button>
                  </div>
                </TableCell>
              </TableRow>
            ))
          ) : (
            <TableRow>
              <TableCell colSpan={5} className="text-center text-muted-foreground py-8">
                No departments found for this tenant.
              </TableCell>
            </TableRow>
          )}
        </TableBody>
      </Table>

      <CreateDepartmentModal
        isOpen={showCreateDialog}
        onClose={() => setShowCreateDialog(false)}
        formData={formData}
        setFormData={setFormData}
        onSubmit={handleCreateSubmit}
        logistiAgents={logistiAgents}
        logistiWorkflows={logistiWorkflows}
      />

      <UpdateDepartmentModal
        isOpen={showUpdateDialog}
        onClose={() => {
          setShowUpdateDialog(false);
          setEditingDepartment(null);
        }}
        formData={formData}
        setFormData={setFormData}
        onSubmit={handleUpdateSubmit}
        logistiAgents={logistiAgents}
        logistiWorkflows={logistiWorkflows}
      />

      <DeleteDepartmentModal
        isOpen={showDeleteDialog}
        onClose={handleDeleteCancel}
        onConfirm={handleDeleteConfirm}
        department={deletingDepartment}
      />

    </div>
  );
}

export default DepartmentsTab;
