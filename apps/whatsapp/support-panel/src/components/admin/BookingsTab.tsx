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
import { CalendarCheck, Edit, Plus, Save, Trash2 } from 'lucide-react';

const emptyForm = () => ({
  lead_id: '',
  contact_id: '',
  sale_id: '',
  package_id: '',
  plan_id: '',
  class_session_id: '',
  assigned_user_id: '',
  student_name: '',
  student_phone: '',
  age: '',
  guardian_name: '',
  guardian_phone: '',
  status: 'pending',
  payment_status: 'unpaid',
  booking_date: '',
  notes: '',
});

const toNullableNumber = (value: string) => (value === '' ? null : Number(value));

export default function BookingsTab() {
  const [bookings, setBookings] = useState<any[]>([]);
  const [leads, setLeads] = useState<any[]>([]);
  const [sales, setSales] = useState<any[]>([]);
  const [packages, setPackages] = useState<any[]>([]);
  const [plans, setPlans] = useState<any[]>([]);
  const [sessions, setSessions] = useState<any[]>([]);
  const [agents, setAgents] = useState<any[]>([]);
  const [editingBooking, setEditingBooking] = useState<any>(null);
  const [form, setForm] = useState<any>(emptyForm());
  const { toast } = useToast();

  const loadData = async () => {
    try {
      const [bookingsRes, leadsRes, salesRes, packagesRes, plansRes, sessionsRes, agentsRes] = await Promise.all([
        adminApi.listBookings(),
        adminApi.listLeads({ per_page: 200 }),
        adminApi.listSales(),
        adminApi.listPackages(),
        adminApi.listPlans(),
        adminApi.listClassSessions({ per_page: 200 }),
        adminApi.listAgents(),
      ]);
      setBookings(Array.isArray(bookingsRes?.data?.data?.data) ? bookingsRes.data.data.data : []);
      setLeads(Array.isArray(leadsRes?.data?.data) ? leadsRes.data.data : Array.isArray(leadsRes?.data?.data?.data) ? leadsRes.data.data.data : []);
      setSales(Array.isArray(salesRes?.data?.data?.data) ? salesRes.data.data.data : []);
      setPackages(Array.isArray(packagesRes?.data?.data) ? packagesRes.data.data : []);
      setPlans(Array.isArray(plansRes?.data?.data) ? plansRes.data.data : []);
      setSessions(Array.isArray(sessionsRes?.data?.data?.data) ? sessionsRes.data.data.data : []);
      setAgents(Array.isArray(agentsRes?.data?.data) ? agentsRes.data.data : []);
    } catch (error) {
      console.error('Failed to load bookings workspace', error);
      toast({ title: 'Error', description: 'Failed to load bookings workspace', variant: 'destructive' });
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const resetForm = () => {
    setEditingBooking(null);
    setForm(emptyForm());
  };

  const saveBooking = async () => {
    const payload = {
      ...form,
      lead_id: toNullableNumber(form.lead_id),
      contact_id: toNullableNumber(form.contact_id),
      sale_id: toNullableNumber(form.sale_id),
      package_id: toNullableNumber(form.package_id),
      plan_id: toNullableNumber(form.plan_id),
      class_session_id: toNullableNumber(form.class_session_id),
      assigned_user_id: toNullableNumber(form.assigned_user_id),
      age: form.age === '' ? null : Number(form.age),
    };

    try {
      if (editingBooking?.id) {
        await adminApi.updateBooking(editingBooking.id, payload);
      } else {
        await adminApi.createBooking(payload);
      }
      resetForm();
      loadData();
    } catch (error) {
      toast({ title: 'Save failed', description: 'Could not save booking.', variant: 'destructive' });
    }
  };

  const openEdit = (booking: any) => {
    setEditingBooking(booking);
    setForm({
      lead_id: booking.lead_id || '',
      contact_id: booking.contact_id || '',
      sale_id: booking.sale_id || '',
      package_id: booking.package_id || '',
      plan_id: booking.plan_id || '',
      class_session_id: booking.class_session_id || '',
      assigned_user_id: booking.assigned_user_id || '',
      student_name: booking.student_name || '',
      student_phone: booking.student_phone || '',
      age: booking.age || '',
      guardian_name: booking.guardian_name || '',
      guardian_phone: booking.guardian_phone || '',
      status: booking.status || 'pending',
      payment_status: booking.payment_status || 'unpaid',
      booking_date: booking.booking_date ? String(booking.booking_date).slice(0, 10) : '',
      notes: booking.notes || '',
    });
  };

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <CalendarCheck className="h-5 w-5" />
              Bookings
            </CardTitle>
            <p className="text-sm text-slate-600">Convert leads or sales into class bookings and session rosters.</p>
          </div>
          <Button onClick={resetForm} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Booking
          </Button>
        </CardHeader>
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
              <Label>Sale</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.sale_id} onChange={(e) => setForm((p: any) => ({ ...p, sale_id: e.target.value }))}>
                <option value="">Select sale</option>
                {sales.map((sale) => <option key={sale.id} value={sale.id}>Sale #{sale.id} - {sale.currency} {sale.final_amount}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Contact ID")}</Label>
              <Input value={form.contact_id} onChange={(e) => setForm((p: any) => ({ ...p, contact_id: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Package")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.package_id} onChange={(e) => setForm((p: any) => ({ ...p, package_id: e.target.value }))}>
                <option value="">Select package</option>
                {packages.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Plan</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.plan_id} onChange={(e) => setForm((p: any) => ({ ...p, plan_id: e.target.value }))}>
                <option value="">Select plan</option>
                {plans.map((plan) => <option key={plan.id} value={plan.id}>{plan.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Class Session</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.class_session_id} onChange={(e) => setForm((p: any) => ({ ...p, class_session_id: e.target.value }))}>
                <option value="">Select session</option>
                {sessions.map((session) => <option key={session.id} value={session.id}>{session.class_title} - {String(session.session_date || '').slice(0, 10)}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Student Name</Label>
              <Input value={form.student_name} onChange={(e) => setForm((p: any) => ({ ...p, student_name: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Student Phone</Label>
              <Input value={form.student_phone} onChange={(e) => setForm((p: any) => ({ ...p, student_phone: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Age</Label>
              <Input type="number" value={form.age} onChange={(e) => setForm((p: any) => ({ ...p, age: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Guardian Name</Label>
              <Input value={form.guardian_name} onChange={(e) => setForm((p: any) => ({ ...p, guardian_name: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Guardian Phone</Label>
              <Input value={form.guardian_phone} onChange={(e) => setForm((p: any) => ({ ...p, guardian_phone: e.target.value }))} />
            </div>
            <div className="space-y-2">
              <Label>Assigned User</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.assigned_user_id} onChange={(e) => setForm((p: any) => ({ ...p, assigned_user_id: e.target.value }))}>
                <option value="">Select user</option>
                {agents.map((agent) => <option key={agent.id} value={agent.id}>{agent.name}</option>)}
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Status")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.status} onChange={(e) => setForm((p: any) => ({ ...p, status: e.target.value }))}>
                <option value="pending">{tr("Pending")}</option>
                <option value="confirmed">Confirmed</option>
                <option value="attended">Attended</option>
                <option value="no_show">No Show</option>
                <option value="cancelled">{tr("Cancelled")}</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>{tr("Payment Status")}</Label>
              <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.payment_status} onChange={(e) => setForm((p: any) => ({ ...p, payment_status: e.target.value }))}>
                <option value="unpaid">{tr("Unpaid")}</option>
                <option value="partial">{tr("Partial")}</option>
                <option value="paid">{tr("Paid")}</option>
                <option value="refunded">{tr("Refunded")}</option>
              </select>
            </div>
            <div className="space-y-2">
              <Label>Booking Date</Label>
              <Input type="date" value={form.booking_date} onChange={(e) => setForm((p: any) => ({ ...p, booking_date: e.target.value }))} />
            </div>
          </div>
          <div className="space-y-2">
            <Label>{tr("Notes")}</Label>
            <Textarea value={form.notes} onChange={(e) => setForm((p: any) => ({ ...p, notes: e.target.value }))} />
          </div>
          <div className="flex items-center gap-3">
            <Button onClick={saveBooking}>
              <Save className="mr-2 h-4 w-4" />
              {editingBooking?.id ? 'Update Booking' : 'Save Booking'}
            </Button>
            {editingBooking?.id && <Button variant="outline" onClick={resetForm}>{tr("Cancel")}</Button>}
          </div>
        </CardContent>
      </Card>

      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg">Booking List</CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Student</TableHead>
                <TableHead>Package / Plan</TableHead>
                <TableHead>Session</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>Payment</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {bookings.map((booking) => (
                <TableRow key={booking.id}>
                  <TableCell>
                    <div className="font-medium">{booking.student_name}</div>
                    <div className="text-xs text-slate-500">{booking.guardian_name || booking.student_phone || '-'}</div>
                  </TableCell>
                  <TableCell>{booking.package?.name || booking.plan?.name || '-'}</TableCell>
                  <TableCell>
                    <div>{booking.class_session?.class_title || '-'}</div>
                    <div className="text-xs text-slate-500">{booking.class_session?.location || ''}</div>
                  </TableCell>
                  <TableCell><Badge>{booking.status}</Badge></TableCell>
                  <TableCell><Badge variant={booking.payment_status === 'paid' ? 'default' : 'secondary'}>{booking.payment_status}</Badge></TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openEdit(booking)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={async () => { await adminApi.deleteBooking(booking.id); loadData(); }}>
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
