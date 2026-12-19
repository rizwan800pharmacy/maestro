import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useToast } from '@/hooks/use-toast';
import { Plus, Save, Trash2, Edit, BookOpen, Package } from 'lucide-react';

const emptyCourse = () => ({
  name: '',
  code: '',
  category: '',
  level: '',
  description: '',
  duration_minutes: 0,
  capacity: 0,
  default_location: '',
  default_emirate: '',
  active: true,
});

const emptyPackage = () => ({
  course_id: '',
  name: '',
  code: '',
  description: '',
  category: '',
  price: 0,
  currency: 'AED',
  duration_minutes: 0,
  capacity: 0,
  location: '',
  emirate: '',
  venue_type: '',
  meeting_point: '',
  terms_and_conditions: '',
  whatsapp_cta_text: '',
  image_path: '',
  active: true,
});

const emptyPlan = () => ({
  package_id: '',
  name: '',
  code: '',
  description: '',
  sessions_count: 0,
  validity_days: 0,
  price: 0,
  currency: 'AED',
  billing_cycle: 'one_time',
  active: true,
});

export default function CatalogTab() {
  const [companies, setCompanies] = useState<any[]>([]);
  const [selectedCompanyId, setSelectedCompanyId] = useState('');
  const [courses, setCourses] = useState<any[]>([]);
  const [packages, setPackages] = useState<any[]>([]);
  const [plans, setPlans] = useState<any[]>([]);
  const [courseForm, setCourseForm] = useState<any>(emptyCourse());
  const [packageForm, setPackageForm] = useState<any>(emptyPackage());
  const [planForm, setPlanForm] = useState<any>(emptyPlan());
  const [editingCourse, setEditingCourse] = useState<any>(null);
  const [editingPackage, setEditingPackage] = useState<any>(null);
  const [editingPlan, setEditingPlan] = useState<any>(null);
  const [showCourseForm, setShowCourseForm] = useState(false);
  const [showPackageForm, setShowPackageForm] = useState(false);
  const [showPlanForm, setShowPlanForm] = useState(false);
  const { toast } = useToast();

  const loadCatalog = async () => {
    try {
      const params = selectedCompanyId ? { tenant_id: selectedCompanyId } : {};
      const [coursesRes, packagesRes, plansRes] = await Promise.all([
        adminApi.listCourses(params),
        adminApi.listPackages(params),
        adminApi.listPlans(params),
      ]);
      setCourses(Array.isArray(coursesRes?.data?.data) ? coursesRes.data.data : []);
      setPackages(Array.isArray(packagesRes?.data?.data) ? packagesRes.data.data : []);
      setPlans(Array.isArray(plansRes?.data?.data) ? plansRes.data.data : []);
    } catch (error) {
      console.error('Failed to load catalog', error);
      setCourses([]);
      setPackages([]);
      setPlans([]);
      toast({
        title: 'Error',
        description: 'Failed to load catalog',
        variant: 'destructive',
      });
    }
  };

  const loadCompanies = async () => {
    try {
      const response = await adminApi.listCompanies();
      const data = Array.isArray(response?.data?.data) ? response.data.data : [];
      setCompanies(data);
      setSelectedCompanyId((current) => current || (data[0]?.id ? String(data[0].id) : ''));
    } catch (error) {
      console.error('Failed to load companies', error);
      setCompanies([]);
    }
  };

  useEffect(() => {
    loadCompanies();
  }, []);

  useEffect(() => {
    loadCatalog();
  }, [selectedCompanyId]);

  const resetCourse = () => {
    setEditingCourse(null);
    setCourseForm(emptyCourse());
    setShowCourseForm(false);
  };

  const resetPackage = () => {
    setEditingPackage(null);
    setPackageForm(emptyPackage());
    setShowPackageForm(false);
  };

  const resetPlan = () => {
    setEditingPlan(null);
    setPlanForm(emptyPlan());
    setShowPlanForm(false);
  };

  const startCourseCreate = () => {
    setEditingCourse(null);
    setCourseForm(emptyCourse());
    setShowCourseForm(true);
  };

  const startPackageCreate = () => {
    setEditingPackage(null);
    setPackageForm(emptyPackage());
    setShowPackageForm(true);
  };

  const startPlanCreate = () => {
    setEditingPlan(null);
    setPlanForm(emptyPlan());
    setShowPlanForm(true);
  };

  const openCourseEdit = (course: any) => {
    setEditingCourse(course);
    setCourseForm({ ...course });
    setShowCourseForm(true);
  };

  const openPackageEdit = (item: any) => {
    setEditingPackage(item);
    setPackageForm({ ...item, course_id: item.course_id || '' });
    setShowPackageForm(true);
  };

  const openPlanEdit = (plan: any) => {
    setEditingPlan(plan);
    setPlanForm({ ...plan, package_id: plan.package_id || '' });
    setShowPlanForm(true);
  };

  const saveCourse = async () => {
    if (!courseForm.name.trim()) return;
    if (companies.length > 0 && !selectedCompanyId) {
      toast({ title: 'Company required', description: 'Select a company before saving course.', variant: 'destructive' });
      return;
    }
    const payload = {
      ...courseForm,
      tenant_id: selectedCompanyId || courseForm.tenant_id,
      duration_minutes: Number(courseForm.duration_minutes || 0),
      capacity: Number(courseForm.capacity || 0),
      active: !!courseForm.active,
    };
    try {
      if (editingCourse?.id) {
        await adminApi.updateCourse(editingCourse.id, payload);
      } else {
        await adminApi.createCourse(payload);
      }
      resetCourse();
      loadCatalog();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save course.',
        variant: 'destructive',
      });
    }
  };

  const savePackage = async () => {
    if (!packageForm.name.trim()) return;
    if (companies.length > 0 && !selectedCompanyId) {
      toast({ title: 'Company required', description: 'Select a company before saving package.', variant: 'destructive' });
      return;
    }
    const payload = {
      ...packageForm,
      tenant_id: selectedCompanyId || packageForm.tenant_id,
      course_id: packageForm.course_id === '' ? null : Number(packageForm.course_id),
      duration_minutes: Number(packageForm.duration_minutes || 0),
      capacity: Number(packageForm.capacity || 0),
      price: Number(packageForm.price || 0),
      active: !!packageForm.active,
    };
    try {
      if (editingPackage?.id) {
        await adminApi.updatePackage(editingPackage.id, payload);
      } else {
        await adminApi.createPackage(payload);
      }
      resetPackage();
      loadCatalog();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save package.',
        variant: 'destructive',
      });
    }
  };

  const savePlan = async () => {
    if (!planForm.name.trim()) return;
    if (companies.length > 0 && !selectedCompanyId) {
      toast({ title: 'Company required', description: 'Select a company before saving plan.', variant: 'destructive' });
      return;
    }
    const payload = {
      ...planForm,
      tenant_id: selectedCompanyId || planForm.tenant_id,
      package_id: planForm.package_id === '' ? null : Number(planForm.package_id),
      sessions_count: Number(planForm.sessions_count || 0),
      validity_days: Number(planForm.validity_days || 0),
      price: Number(planForm.price || 0),
      active: !!planForm.active,
    };
    try {
      if (editingPlan?.id) {
        await adminApi.updatePlan(editingPlan.id, payload);
      } else {
        await adminApi.createPlan(payload);
      }
      resetPlan();
      loadCatalog();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save plan.',
        variant: 'destructive',
      });
    }
  };

  return (
    <div className="space-y-6">
      {companies.length > 0 && (
        <Card className="border-slate-200">
          <CardHeader>
            <CardTitle className="text-lg">Company Catalog</CardTitle>
            <p className="text-sm text-slate-600">Choose which company owns these courses, packages, and plans.</p>
          </CardHeader>
          <CardContent>
            <div className="max-w-md space-y-2">
              <Label>{tr("Company")}</Label>
              <select
                className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                value={selectedCompanyId}
                onChange={(e) => setSelectedCompanyId(e.target.value)}
              >
                {companies.map((company) => (
                  <option key={company.id} value={company.id}>{company.name}</option>
                ))}
              </select>
            </div>
          </CardContent>
        </Card>
      )}

      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <BookOpen className="h-5 w-5" />
              Courses
            </CardTitle>
            <p className="text-sm text-slate-600">Tenant-specific course catalog for each company.</p>
          </div>
          <Button onClick={startCourseCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Course
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          {showCourseForm && (
          <>
            <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2 md:col-span-2">
              <Label>{tr("Name")}</Label>
              <Input value={courseForm.name} onChange={(e) => setCourseForm((p: any) => ({ ...p, name: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Code")}</Label>
              <Input value={courseForm.code} onChange={(e) => setCourseForm((p: any) => ({ ...p, code: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Category")}</Label>
              <Input value={courseForm.category} onChange={(e) => setCourseForm((p: any) => ({ ...p, category: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Level</Label>
              <Input value={courseForm.level} onChange={(e) => setCourseForm((p: any) => ({ ...p, level: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Duration Minutes</Label>
              <Input type="number" value={courseForm.duration_minutes} onChange={(e) => setCourseForm((p: any) => ({ ...p, duration_minutes: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Capacity")}</Label>
              <Input type="number" value={courseForm.capacity} onChange={(e) => setCourseForm((p: any) => ({ ...p, capacity: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Default Location</Label>
              <Input value={courseForm.default_location} onChange={(e) => setCourseForm((p: any) => ({ ...p, default_location: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Default Emirate</Label>
              <Input value={courseForm.default_emirate} onChange={(e) => setCourseForm((p: any) => ({ ...p, default_emirate: e.target.value }))} />
            </div>
          </div>
            <div className="space-y-2">
            <Label>{tr("Description")}</Label>
            <Textarea value={courseForm.description} onChange={(e) => setCourseForm((p: any) => ({ ...p, description: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={saveCourse}>
              <Save className="mr-2 h-4 w-4" />
              {editingCourse?.id ? 'Update Course' : 'Save Course'}
            </Button>
            <Button variant="outline" onClick={resetCourse}>{tr("Cancel")}</Button>
          </div>
          </>
          )}
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Name")}</TableHead>
                <TableHead>{tr("Code")}</TableHead>
                <TableHead>{tr("Category")}</TableHead>
                <TableHead>Level</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {courses.map((course) => (
                <TableRow key={course.id}>
                  <TableCell>{course.name}</TableCell>
                  <TableCell>{course.code || '-'}</TableCell>
                  <TableCell>{course.category || '-'}</TableCell>
                  <TableCell>{course.level || '-'}</TableCell>
                  <TableCell><Badge>{course.active ? 'Active' : 'Inactive'}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openCourseEdit(course)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deleteCourse(course.id); loadCatalog(); }}>
                        <Trash2 className="mr-2 h-4 w-4" />
                        {tr("Delete")}
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>

      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <Package className="h-5 w-5" />
              Packages
            </CardTitle>
            <p className="text-sm text-slate-600">Commercial offers per company, linked to a course when needed.</p>
          </div>
          <Button onClick={startPackageCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Package
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          {showPackageForm && (
          <>
            <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2 md:col-span-2">
              <Label>{tr("Name")}</Label>
              <Input value={packageForm.name} onChange={(e) => setPackageForm((p: any) => ({ ...p, name: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Code")}</Label>
              <Input value={packageForm.code} onChange={(e) => setPackageForm((p: any) => ({ ...p, code: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Course</Label>
              <select
                className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                value={packageForm.course_id}
                onChange={(e) => setPackageForm((p: any) => ({ ...p, course_id: e.target.value }))}
              >
                <option value="">No linked course</option>
                {courses.map((course) => <option key={course.id} value={course.id}>{course.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Category")}</Label>
              <Input value={packageForm.category} onChange={(e) => setPackageForm((p: any) => ({ ...p, category: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Price")}</Label>
              <Input type="number" value={packageForm.price} onChange={(e) => setPackageForm((p: any) => ({ ...p, price: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Currency")}</Label>
              <Input value={packageForm.currency} onChange={(e) => setPackageForm((p: any) => ({ ...p, currency: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Location")}</Label>
              <Input value={packageForm.location} onChange={(e) => setPackageForm((p: any) => ({ ...p, location: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Emirate</Label>
              <Input value={packageForm.emirate} onChange={(e) => setPackageForm((p: any) => ({ ...p, emirate: e.target.value }))} />
            </div>
          </div>
            <div className="space-y-2">
            <Label>{tr("Description")}</Label>
            <Textarea value={packageForm.description} onChange={(e) => setPackageForm((p: any) => ({ ...p, description: e.target.value }))} />
          </div>
          <div className="space-y-2">
            <Label>WhatsApp CTA</Label>
            <Input value={packageForm.whatsapp_cta_text} onChange={(e) => setPackageForm((p: any) => ({ ...p, whatsapp_cta_text: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={savePackage}>
              <Save className="mr-2 h-4 w-4" />
              {editingPackage?.id ? 'Update Package' : 'Save Package'}
            </Button>
            <Button variant="outline" onClick={resetPackage}>{tr("Cancel")}</Button>
          </div>
          </>
          )}
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Name")}</TableHead>
                <TableHead>Course</TableHead>
                <TableHead>{tr("Price")}</TableHead>
                <TableHead>Emirate</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {packages.map((item) => (
                <TableRow key={item.id}>
                  <TableCell>{item.name}</TableCell>
                  <TableCell>{item.course?.name || '-'}</TableCell>
                  <TableCell>{item.currency} {item.price}</TableCell>
                  <TableCell>{item.emirate || '-'}</TableCell>
                  <TableCell><Badge>{item.active ? 'Active' : 'Inactive'}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openPackageEdit(item)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deletePackage(item.id); loadCatalog(); }}>
                        <Trash2 className="mr-2 h-4 w-4" />
                        {tr("Delete")}
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>

      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <Package className="h-5 w-5" />
              Plans
            </CardTitle>
            <p className="text-sm text-slate-600">Session packs, terms, and recurring offers linked to packages.</p>
          </div>
          <Button onClick={startPlanCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Plan
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          {showPlanForm && (
          <>
            <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2 md:col-span-2">
              <Label>{tr("Name")}</Label>
              <Input value={planForm.name} onChange={(e) => setPlanForm((p: any) => ({ ...p, name: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Code")}</Label>
              <Input value={planForm.code} onChange={(e) => setPlanForm((p: any) => ({ ...p, code: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Package")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={planForm.package_id} onChange={(e) => setPlanForm((p: any) => ({ ...p, package_id: e.target.value }))}>
                <option value="">No linked package</option>
                {packages.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Sessions</Label>
              <Input type="number" value={planForm.sessions_count} onChange={(e) => setPlanForm((p: any) => ({ ...p, sessions_count: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Validity Days</Label>
              <Input type="number" value={planForm.validity_days} onChange={(e) => setPlanForm((p: any) => ({ ...p, validity_days: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Billing Cycle</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={planForm.billing_cycle} onChange={(e) => setPlanForm((p: any) => ({ ...p, billing_cycle: e.target.value }))}>
                <option value="one_time">One Time</option>
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
                <option value="term">Term</option>
                <option value="custom">Custom</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Price")}</Label>
              <Input type="number" value={planForm.price} onChange={(e) => setPlanForm((p: any) => ({ ...p, price: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Currency")}</Label>
              <Input value={planForm.currency} onChange={(e) => setPlanForm((p: any) => ({ ...p, currency: e.target.value }))} />
            </div>
          </div>
            <div className="space-y-2">
            <Label>{tr("Description")}</Label>
            <Textarea value={planForm.description} onChange={(e) => setPlanForm((p: any) => ({ ...p, description: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={savePlan}>
              <Save className="mr-2 h-4 w-4" />
              {editingPlan?.id ? 'Update Plan' : 'Save Plan'}
            </Button>
            <Button variant="outline" onClick={resetPlan}>{tr("Cancel")}</Button>
          </div>
          </>
          )}
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Name")}</TableHead>
                <TableHead>{tr("Package")}</TableHead>
                <TableHead>Sessions</TableHead>
                <TableHead>Validity</TableHead>
                <TableHead>{tr("Price")}</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {plans.map((plan) => (
                <TableRow key={plan.id}>
                  <TableCell>{plan.name}</TableCell>
                  <TableCell>{plan.package?.name || '-'}</TableCell>
                  <TableCell>{plan.sessions_count}</TableCell>
                  <TableCell>{plan.validity_days} days</TableCell>
                  <TableCell>{plan.currency} {plan.price}</TableCell>
                  <TableCell><Badge>{plan.active ? 'Active' : 'Inactive'}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openPlanEdit(plan)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deletePlan(plan.id); loadCatalog(); }}>
                        <Trash2 className="mr-2 h-4 w-4" />
                        {tr("Delete")}
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>
    </div>
  );
}
