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
import { Plus, Save, Trash2, Edit, DollarSign } from 'lucide-react';

const emptyForm = () => ({
  lead_id: '',
  contact_id: '',
  course_id: '',
  package_id: '',
  salesperson_user_id: '',
  stage: 'new',
  status: 'open',
  quoted_amount: 0,
  discount_amount: 0,
  final_amount: 0,
  currency: 'AED',
  quoted_at: '',
  closed_at: '',
  close_reason: '',
  notes: '',
});

export default function SalesTab() {
  const [sales, setSales] = useState<any[]>([]);
  const [courses, setCourses] = useState<any[]>([]);
  const [packages, setPackages] = useState<any[]>([]);
  const [leads, setLeads] = useState<any[]>([]);
  const [agents, setAgents] = useState<any[]>([]);
  const [editingSale, setEditingSale] = useState<any>(null);
  const [form, setForm] = useState<any>(emptyForm());
  const [showForm, setShowForm] = useState(false);
  const { toast } = useToast();

  const loadData = async () => {
    try {
      const [salesRes, coursesRes, packagesRes, leadsRes, agentsRes] = await Promise.all([
        adminApi.listSales(),
        adminApi.listCourses(),
        adminApi.listPackages(),
        adminApi.listLeads({ per_page: 200 }),
        adminApi.listAgents(),
      ]);
      setSales(Array.isArray(salesRes?.data?.data?.data) ? salesRes.data.data.data : []);
      setCourses(Array.isArray(coursesRes?.data?.data) ? coursesRes.data.data : []);
      setPackages(Array.isArray(packagesRes?.data?.data) ? packagesRes.data.data : []);
      setLeads(Array.isArray(leadsRes?.data?.data) ? leadsRes.data.data : Array.isArray(leadsRes?.data?.data?.data) ? leadsRes.data.data.data : []);
      setAgents(Array.isArray(agentsRes?.data?.data) ? agentsRes.data.data : []);
    } catch (error) {
      console.error('Failed to load sales workspace', error);
      setSales([]);
      setCourses([]);
      setPackages([]);
      setLeads([]);
      setAgents([]);
      toast({
        title: 'Error',
        description: 'Failed to load sales workspace',
        variant: 'destructive',
      });
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const resetForm = () => {
    setEditingSale(null);
    setForm(emptyForm());
    setShowForm(false);
  };

  const startCreate = () => {
    setEditingSale(null);
    setForm(emptyForm());
    setShowForm(true);
  };

  const saveSale = async () => {
    const payload = {
      ...form,
      lead_id: form.lead_id === '' ? null : Number(form.lead_id),
      contact_id: form.contact_id === '' ? null : Number(form.contact_id),
      course_id: form.course_id === '' ? null : Number(form.course_id),
      package_id: form.package_id === '' ? null : Number(form.package_id),
      salesperson_user_id: form.salesperson_user_id === '' ? null : Number(form.salesperson_user_id),
      quoted_amount: Number(form.quoted_amount || 0),
      discount_amount: Number(form.discount_amount || 0),
      final_amount: Number(form.final_amount || 0),
    };

    try {
      if (editingSale?.id) {
        await adminApi.updateSale(editingSale.id, payload);
      } else {
        await adminApi.createSale(payload);
      }
      resetForm();
      loadData();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save sales record.',
        variant: 'destructive',
      });
    }
  };

  const openEdit = (sale: any) => {
    setEditingSale(sale);
    setShowForm(true);
    setForm({
      lead_id: sale.lead_id || '',
      contact_id: sale.contact_id || '',
      course_id: sale.course_id || '',
      package_id: sale.package_id || '',
      salesperson_user_id: sale.salesperson_user_id || '',
      stage: sale.stage || 'new',
      status: sale.status || 'open',
      quoted_amount: sale.quoted_amount || 0,
      discount_amount: sale.discount_amount || 0,
      final_amount: sale.final_amount || 0,
      currency: sale.currency || 'AED',
      quoted_at: sale.quoted_at ? String(sale.quoted_at).slice(0, 10) : '',
      closed_at: sale.closed_at ? String(sale.closed_at).slice(0, 10) : '',
      close_reason: sale.close_reason || '',
      notes: sale.notes || '',
    });
  };

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <DollarSign className="h-5 w-5" />
              Sales Records
            </CardTitle>
            <p className="text-sm text-slate-600">Quote and deal tracking tied to the tenant catalog.</p>
          </div>
          <Button onClick={startCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Sales Record
          </Button>
        </CardHeader>
        {showForm && (
        <CardContent className="space-y-4">
          <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2">
              <Label>{tr("Lead")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.lead_id} onChange={(e) => setForm((p: any) => ({ ...p, lead_id: e.target.value }))}>
                <option value="">{tr("Select lead")}</option>
                {leads.map((lead) => <option key={lead.id} value={lead.id}>{lead.title || `Lead #${lead.id}`}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Contact ID")}</Label>
              <Input value={form.contact_id} onChange={(e) => setForm((p: any) => ({ ...p, contact_id: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Salesperson")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.salesperson_user_id} onChange={(e) => setForm((p: any) => ({ ...p, salesperson_user_id: e.target.value }))}>
                <option value="">Select salesperson</option>
                {agents.map((agent) => <option key={agent.id} value={agent.id}>{agent.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Course</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.course_id} onChange={(e) => setForm((p: any) => ({ ...p, course_id: e.target.value }))}>
                <option value="">Select course</option>
                {courses.map((course) => <option key={course.id} value={course.id}>{course.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Package")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.package_id} onChange={(e) => setForm((p: any) => ({ ...p, package_id: e.target.value }))}>
                <option value="">Select package</option>
                {packages.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Stage")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.stage} onChange={(e) => setForm((p: any) => ({ ...p, stage: e.target.value }))}>
                <option value="new">{tr("New")}</option>
                <option value="qualified">Qualified</option>
                <option value="proposed">Proposed</option>
                <option value="quoted">Quoted</option>
                <option value="booked">Booked</option>
                <option value="won">{tr("Won")}</option>
                <option value="lost">{tr("Lost")}</option>
                <option value="cancelled">{tr("Cancelled")}</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Status")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.status} onChange={(e) => setForm((p: any) => ({ ...p, status: e.target.value }))}>
                <option value="open">{tr("Open")}</option>
                <option value="won">{tr("Won")}</option>
                <option value="lost">{tr("Lost")}</option>
                <option value="cancelled">{tr("Cancelled")}</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>Quoted Amount</Label>
              <Input type="number" value={form.quoted_amount} onChange={(e) => setForm((p: any) => ({ ...p, quoted_amount: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Discount Amount</Label>
              <Input type="number" value={form.discount_amount} onChange={(e) => setForm((p: any) => ({ ...p, discount_amount: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Final Amount</Label>
              <Input type="number" value={form.final_amount} onChange={(e) => setForm((p: any) => ({ ...p, final_amount: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Currency")}</Label>
              <Input value={form.currency} onChange={(e) => setForm((p: any) => ({ ...p, currency: e.target.value }))} />
            </div>
          </div>
          <div className="grid gap-4 md:grid-cols-2">
            <div className="space-y-2">
              <Label>Quoted At</Label>
              <Input type="date" value={form.quoted_at} onChange={(e) => setForm((p: any) => ({ ...p, quoted_at: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Closed At</Label>
              <Input type="date" value={form.closed_at} onChange={(e) => setForm((p: any) => ({ ...p, closed_at: e.target.value }))} />
            </div>
          </div>
          <div className="space-y-2">
            <Label>Close Reason</Label>
            <Input value={form.close_reason} onChange={(e) => setForm((p: any) => ({ ...p, close_reason: e.target.value }))} />
          </div>
          <div className="space-y-2">
            <Label>{tr("Notes")}</Label>
            <Textarea value={form.notes} onChange={(e) => setForm((p: any) => ({ ...p, notes: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={saveSale}>
              <Save className="mr-2 h-4 w-4" />
              {editingSale?.id ? 'Update Sale' : 'Save Sale'}
            </Button>
            <Button variant="outline" onClick={resetForm}>{tr("Cancel")}</Button>
          </div>
        </CardContent>
        )}
      </Card>

      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg">Sales List</CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Lead")}</TableHead>
                <TableHead>Course / Package</TableHead>
                <TableHead>{tr("Stage")}</TableHead>
                <TableHead>{tr("Amount")}</TableHead>
                <TableHead>{tr("Salesperson")}</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {sales.map((sale) => (
                <TableRow key={sale.id}>
                  <TableCell>{sale.lead?.title || `#${sale.lead_id || '-'}`}</TableCell>
                  <TableCell>
                    <div className="font-medium">{sale.package?.name || sale.course?.name || '-'}</div>
                    <div className="text-xs text-slate-500">{sale.currency} {sale.final_amount}</div>
                  </TableCell>
                  <TableCell><Badge>{sale.stage}</Badge></TableCell>
                  <TableCell>{sale.currency} {sale.final_amount}</TableCell>
                  <TableCell>{sale.salesperson?.name || '-'}</TableCell>
                  <TableCell><Badge variant={sale.status === 'won' ? 'default' : 'secondary'}>{sale.status}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openEdit(sale)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deleteSale(sale.id); loadData(); }}>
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
