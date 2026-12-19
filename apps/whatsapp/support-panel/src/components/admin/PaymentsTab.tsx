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
import { CreditCard, Edit, Plus, Save, Trash2 } from 'lucide-react';

const emptyForm = () => ({
  sale_id: '',
  lead_id: '',
  contact_id: '',
  class_session_id: '',
  received_by_user_id: '',
  amount: 0,
  currency: 'AED',
  status: 'pending',
  method: 'manual',
  reference_no: '',
  due_date: '',
  received_at: '',
  notes: '',
});

const toNullableNumber = (value: string) => (value === '' ? null : Number(value));

export default function PaymentsTab() {
  const [payments, setPayments] = useState<any[]>([]);
  const [sales, setSales] = useState<any[]>([]);
  const [leads, setLeads] = useState<any[]>([]);
  const [sessions, setSessions] = useState<any[]>([]);
  const [agents, setAgents] = useState<any[]>([]);
  const [editingPayment, setEditingPayment] = useState<any>(null);
  const [form, setForm] = useState<any>(emptyForm());
  const [showForm, setShowForm] = useState(false);
  const { toast } = useToast();

  const loadData = async () => {
    try {
      const [paymentsRes, salesRes, leadsRes, sessionsRes, agentsRes] = await Promise.all([
        adminApi.listPayments(),
        adminApi.listSales(),
        adminApi.listLeads({ per_page: 200 }),
        adminApi.listClassSessions({ per_page: 200 }),
        adminApi.listAgents(),
      ]);
      setPayments(Array.isArray(paymentsRes?.data?.data?.data) ? paymentsRes.data.data.data : []);
      setSales(Array.isArray(salesRes?.data?.data?.data) ? salesRes.data.data.data : []);
      setLeads(Array.isArray(leadsRes?.data?.data) ? leadsRes.data.data : Array.isArray(leadsRes?.data?.data?.data) ? leadsRes.data.data.data : []);
      setSessions(Array.isArray(sessionsRes?.data?.data?.data) ? sessionsRes.data.data.data : []);
      setAgents(Array.isArray(agentsRes?.data?.data) ? agentsRes.data.data : []);
    } catch (error) {
      console.error('Failed to load payments workspace', error);
      setPayments([]);
      setSales([]);
      setLeads([]);
      setSessions([]);
      setAgents([]);
      toast({
        title: 'Error',
        description: 'Failed to load payments workspace',
        variant: 'destructive',
      });
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const resetForm = () => {
    setEditingPayment(null);
    setForm(emptyForm());
    setShowForm(false);
  };

  const startCreate = () => {
    setEditingPayment(null);
    setForm(emptyForm());
    setShowForm(true);
  };

  const savePayment = async () => {
    const payload = {
      ...form,
      sale_id: toNullableNumber(form.sale_id),
      lead_id: toNullableNumber(form.lead_id),
      contact_id: toNullableNumber(form.contact_id),
      class_session_id: toNullableNumber(form.class_session_id),
      received_by_user_id: toNullableNumber(form.received_by_user_id),
      amount: Number(form.amount || 0),
      received_at: form.received_at ? `${form.received_at} 00:00:00` : null,
    };

    try {
      if (editingPayment?.id) {
        await adminApi.updatePayment(editingPayment.id, payload);
      } else {
        await adminApi.createPayment(payload);
      }
      resetForm();
      loadData();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save payment record.',
        variant: 'destructive',
      });
    }
  };

  const openEdit = (payment: any) => {
    setEditingPayment(payment);
    setShowForm(true);
    setForm({
      sale_id: payment.sale_id || '',
      lead_id: payment.lead_id || '',
      contact_id: payment.contact_id || '',
      class_session_id: payment.class_session_id || '',
      received_by_user_id: payment.received_by_user_id || '',
      amount: payment.amount || 0,
      currency: payment.currency || 'AED',
      status: payment.status || 'pending',
      method: payment.method || 'manual',
      reference_no: payment.reference_no || '',
      due_date: payment.due_date ? String(payment.due_date).slice(0, 10) : '',
      received_at: payment.received_at ? String(payment.received_at).slice(0, 10) : '',
      notes: payment.notes || '',
    });
  };

  const saleLabel = (sale: any) => {
    const title = sale.package?.name || sale.course?.name || sale.lead?.title || `Sale #${sale.id}`;
    return `${title} - ${sale.currency || 'AED'} ${sale.final_amount || 0}`;
  };

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <CreditCard className="h-5 w-5" />
              Payments
            </CardTitle>
            <p className="text-sm text-slate-600">Track due, partial, paid, refunded, and manual collection records.</p>
          </div>
          <Button onClick={startCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Payment
          </Button>
        </CardHeader>
        {showForm && (
        <CardContent className="space-y-4">
          <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2">
              <Label>Sale</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.sale_id} onChange={(e) => setForm((p: any) => ({ ...p, sale_id: e.target.value }))}>
                <option value="">Select sale</option>
                {sales.map((sale) => <option key={sale.id} value={sale.id}>{saleLabel(sale)}</option>)}
              </select>
            </div>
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
              <Label>Class Session</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.class_session_id} onChange={(e) => setForm((p: any) => ({ ...p, class_session_id: e.target.value }))}>
                <option value="">Select session</option>
                {sessions.map((session) => <option key={session.id} value={session.id}>{session.class_title} - {String(session.session_date || '').slice(0, 10)}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Received By</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.received_by_user_id} onChange={(e) => setForm((p: any) => ({ ...p, received_by_user_id: e.target.value }))}>
                <option value="">Select user</option>
                {agents.map((agent) => <option key={agent.id} value={agent.id}>{agent.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Amount")}</Label>
              <Input type="number" value={form.amount} onChange={(e) => setForm((p: any) => ({ ...p, amount: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Currency")}</Label>
              <Input value={form.currency} onChange={(e) => setForm((p: any) => ({ ...p, currency: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Status")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.status} onChange={(e) => setForm((p: any) => ({ ...p, status: e.target.value }))}>
                <option value="pending">{tr("Pending")}</option>
                <option value="partial">{tr("Partial")}</option>
                <option value="paid">{tr("Paid")}</option>
                <option value="failed">Failed</option>
                <option value="refunded">{tr("Refunded")}</option>
                <option value="cancelled">{tr("Cancelled")}</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Method")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.method} onChange={(e) => setForm((p: any) => ({ ...p, method: e.target.value }))}>
                <option value="manual">Manual</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="card">Card</option>
                <option value="payment_link">Payment Link</option>
                <option value="tabby">Tabby</option>
                <option value="tamara">Tamara</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>Reference No</Label>
              <Input value={form.reference_no} onChange={(e) => setForm((p: any) => ({ ...p, reference_no: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Due Date</Label>
              <Input type="date" value={form.due_date} onChange={(e) => setForm((p: any) => ({ ...p, due_date: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Received Date</Label>
              <Input type="date" value={form.received_at} onChange={(e) => setForm((p: any) => ({ ...p, received_at: e.target.value }))} />
            </div>
          </div>
          <div className="space-y-2">
            <Label>{tr("Notes")}</Label>
            <Textarea value={form.notes} onChange={(e) => setForm((p: any) => ({ ...p, notes: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={savePayment}>
              <Save className="mr-2 h-4 w-4" />
              {editingPayment?.id ? 'Update Payment' : 'Save Payment'}
            </Button>
            <Button variant="outline" onClick={resetForm}>{tr("Cancel")}</Button>
          </div>
        </CardContent>
        )}
      </Card>

      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg">Payment List</CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Lead / Sale</TableHead>
                <TableHead>Session</TableHead>
                <TableHead>{tr("Method")}</TableHead>
                <TableHead>{tr("Amount")}</TableHead>
                <TableHead>{tr("Due")}</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {payments.map((payment) => (
                <TableRow key={payment.id}>
                  <TableCell>
                    <div className="font-medium">{payment.lead?.title || payment.sale?.package?.name || payment.sale?.course?.name || `#${payment.sale_id || '-'}`}</div>
                    <div className="text-xs text-slate-500">{payment.contact?.name || payment.contact?.phone_e164 || payment.reference_no || '-'}</div>
                  </TableCell>
                  <TableCell>
                    <div>{payment.class_session?.class_title || '-'}</div>
                    <div className="text-xs text-slate-500">{payment.class_session?.location || payment.class_session?.emirate || ''}</div>
                  </TableCell>
                  <TableCell>{String(payment.method || '').replace('_', ' ')}</TableCell>
                  <TableCell>{payment.currency} {payment.amount}</TableCell>
                  <TableCell>{payment.due_date ? String(payment.due_date).slice(0, 10) : '-'}</TableCell>
                  <TableCell><Badge variant={payment.status === 'paid' ? 'default' : 'secondary'}>{payment.status}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openEdit(payment)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deletePayment(payment.id); loadData(); }}>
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
