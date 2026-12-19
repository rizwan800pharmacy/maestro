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
import { Plus, Save, Trash2, Edit, Users } from 'lucide-react';

const dayLabels = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

const emptyRosterRow = (sort_order = 0) => ({
  student_name: '',
  student_phone: '',
  age: '',
  guardian_name: '',
  guardian_phone: '',
  social_media_flag: false,
  payment_status: 'unpaid',
  payment_note: '',
  remarks: '',
  sort_order,
});

const emptyForm = () => ({
  class_title: '',
  subject: '',
  duration_minutes: 240,
  session_date: '',
  start_time: '',
  end_time: '',
  location: '',
  emirate: '',
  staff_label: '',
  day_of_week: 5,
  recurrence_rule: 'weekly',
  recurrence_end_date: '',
  capacity: 0,
  status: 'scheduled',
  notes: '',
  roster: [emptyRosterRow(0)],
});

export default function SchedulesTab() {
  const [sessions, setSessions] = useState<any[]>([]);
  const [editingSession, setEditingSession] = useState<any>(null);
  const [formData, setFormData] = useState<any>(emptyForm());
  const [showForm, setShowForm] = useState(false);
  const { toast } = useToast();

  const loadSessions = async () => {
    try {
      const response = await adminApi.listClassSessions({ per_page: 50 });
      const payload = response?.data;
      const data = Array.isArray(payload)
        ? payload
        : Array.isArray(payload?.data)
          ? payload.data
          : Array.isArray(payload?.data?.data)
            ? payload.data.data
            : [];
      setSessions(data);
    } catch (error) {
      console.error('Failed to load class sessions', error);
      setSessions([]);
      toast({
        title: 'Error',
        description: 'Failed to load class sessions',
        variant: 'destructive',
      });
    }
  };

  useEffect(() => {
    loadSessions();
  }, []);

  const resetForm = () => {
    setEditingSession(null);
    setFormData(emptyForm());
    setShowForm(false);
  };

  const startCreate = () => {
    setEditingSession(null);
    setFormData(emptyForm());
    setShowForm(true);
  };

  const updateField = (field: string, value: any) => {
    setFormData((prev: any) => ({ ...prev, [field]: value }));
  };

  const updateRoster = (index: number, field: string, value: any) => {
    setFormData((prev: any) => ({
      ...prev,
      roster: prev.roster.map((row: any, idx: number) => (idx === index ? { ...row, [field]: value } : row)),
    }));
  };

  const addRosterRow = () => {
    setFormData((prev: any) => ({
      ...prev,
      roster: [...prev.roster, emptyRosterRow(prev.roster.length)],
    }));
  };

  const removeRosterRow = (index: number) => {
    setFormData((prev: any) => ({
      ...prev,
      roster: prev.roster.length > 1 ? prev.roster.filter((_: any, idx: number) => idx !== index) : prev.roster,
    }));
  };

  const handleEdit = (session: any) => {
    setEditingSession(session);
    setShowForm(true);
    setFormData({
      class_title: session.class_title || '',
      subject: session.subject || '',
      duration_minutes: session.duration_minutes || 0,
      session_date: session.session_date ? String(session.session_date).slice(0, 10) : '',
      start_time: session.start_time || '',
      end_time: session.end_time || '',
      location: session.location || '',
      emirate: session.emirate || '',
      staff_label: session.staff_label || '',
      day_of_week: session.day_of_week ?? 5,
      recurrence_rule: session.recurrence_rule || 'weekly',
      recurrence_end_date: session.recurrence_end_date ? String(session.recurrence_end_date).slice(0, 10) : '',
      capacity: session.capacity || 0,
      status: session.status || 'scheduled',
      notes: session.notes || '',
      roster: Array.isArray(session.roster_entries) && session.roster_entries.length > 0
        ? session.roster_entries.map((row: any, index: number) => ({
            student_name: row.student_name || '',
            student_phone: row.student_phone || '',
            age: row.age ?? '',
            guardian_name: row.guardian_name || '',
            guardian_phone: row.guardian_phone || '',
            social_media_flag: !!row.social_media_flag,
            payment_status: row.payment_status || 'unpaid',
            payment_note: row.payment_note || '',
            remarks: row.remarks || '',
            sort_order: row.sort_order ?? index,
          }))
        : [emptyRosterRow(0)],
    });
  };

  const handleSubmit = async () => {
    if (!formData.class_title.trim() || !formData.session_date) {
      toast({
        title: 'Missing fields',
        description: 'Class title and session date are required.',
        variant: 'destructive',
      });
      return;
    }

    const payload = {
      ...formData,
      duration_minutes: Number(formData.duration_minutes || 0),
      capacity: Number(formData.capacity || 0),
      day_of_week: formData.day_of_week === '' || formData.day_of_week === null ? null : Number(formData.day_of_week),
      roster: (formData.roster || []).map((row: any, index: number) => ({
        ...row,
        age: row.age === '' ? null : Number(row.age),
        sort_order: row.sort_order === '' || row.sort_order === null ? index : Number(row.sort_order),
      })),
    };

    try {
      if (editingSession?.id) {
        await adminApi.updateClassSession(editingSession.id, payload);
        toast({
          title: 'Session updated',
          description: `${formData.class_title} has been updated.`,
        });
      } else {
        await adminApi.createClassSession(payload);
        toast({
          title: 'Session created',
          description: `${formData.class_title} has been created.`,
        });
      }
      resetForm();
      loadSessions();
    } catch (error) {
      console.error('Failed to save class session', error);
      toast({
        title: 'Save failed',
        description: 'Could not save the class session.',
        variant: 'destructive',
      });
    }
  };

  const handleDelete = async (id: number) => {
    if (!confirm('Delete this class session?')) return;
    try {
      await adminApi.deleteClassSession(id);
      loadSessions();
      toast({
        title: 'Session deleted',
        description: 'The class session has been removed.',
      });
    } catch (error) {
      toast({
        title: 'Delete failed',
        description: 'Could not delete the class session.',
        variant: 'destructive',
      });
    }
  };

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg">Class Session Builder</CardTitle>
            <p className="text-sm text-slate-600">Create weekly class sheets with a student roster and payment notes.</p>
          </div>
          <Button onClick={startCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Session
          </Button>
        </CardHeader>
        {showForm && (
        <CardContent className="space-y-4">
          <div className="grid gap-4 md:grid-cols-3">
            <div className="space-y-2 md:col-span-2">
              <Label>Class Title</Label>
              <Input value={formData.class_title} onChange={(e) => updateField('class_title', e.target.value)} placeholder="Weekly Practice Trips" />
            </div>
            <div className="space-y-2">
              <Label>Subject</Label>
              <Input value={formData.subject} onChange={(e) => updateField('subject', e.target.value)} placeholder="Practice Sessions" />
            </div>
            <div className="space-y-2">
              <Label>Session Date</Label>
              <Input type="date" value={formData.session_date} onChange={(e) => updateField('session_date', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Start Time")}</Label>
              <Input type="time" value={formData.start_time} onChange={(e) => updateField('start_time', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>{tr("End Time")}</Label>
              <Input type="time" value={formData.end_time} onChange={(e) => updateField('end_time', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Duration Minutes</Label>
              <Input type="number" value={formData.duration_minutes} onChange={(e) => updateField('duration_minutes', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Emirate</Label>
              <Input value={formData.emirate} onChange={(e) => updateField('emirate', e.target.value)} placeholder="Dubai" />
            </div>
            <div className="space-y-2">
              <Label>{tr("Location")}</Label>
              <Input value={formData.location} onChange={(e) => updateField('location', e.target.value)} placeholder="Palm Jumeirah" />
            </div>
            <div className="space-y-2">
              <Label>{tr("Staff")}</Label>
              <Input value={formData.staff_label} onChange={(e) => updateField('staff_label', e.target.value)} placeholder="Malaka & Nadu" />
            </div>
            <div className="space-y-2">
              <Label>Day of Week</Label>
              <select
                className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                value={formData.day_of_week}
                onChange={(e) => updateField('day_of_week', e.target.value)}
              >
                {dayLabels.map((label, index) => (
                  <option key={label} value={index}>{label}</option>
                ))}
              </select>
            </div>
            <div className="space-y-2">
              <Label>Recurrence Rule</Label>
              <Input value={formData.recurrence_rule} onChange={(e) => updateField('recurrence_rule', e.target.value)} placeholder="weekly" />
            </div>
            <div className="space-y-2">
              <Label>Recurrence End</Label>
              <Input type="date" value={formData.recurrence_end_date} onChange={(e) => updateField('recurrence_end_date', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Capacity")}</Label>
              <Input type="number" value={formData.capacity} onChange={(e) => updateField('capacity', e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>{tr("Status")}</Label>
              <select
                className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                value={formData.status}
                onChange={(e) => updateField('status', e.target.value)}
              >
                <option value="draft">Draft</option>
                <option value="scheduled">Scheduled</option>
                <option value="completed">{tr("Completed")}</option>
                <option value="cancelled">{tr("Cancelled")}</option>
              </select>
            </div>
          </div>

          <div className="space-y-2">
            <Label>{tr("Notes")}</Label>
            <Textarea value={formData.notes} onChange={(e) => updateField('notes', e.target.value)} placeholder="Session notes, payment reminders, roster instructions..." />
          </div>

          <div className="space-y-3">
            <div className="flex items-center justify-between">
              <div>
                <Label>Roster</Label>
                <p className="text-xs text-slate-500">One row per student, guardian and payment status.</p>
              </div>
              <Button type="button" variant="outline" size="sm" onClick={addRosterRow}>
                Add Student
              </Button>
            </div>

            <div className="space-y-3">
              {formData.roster.map((row: any, index: number) => (
                <Card key={index} className="border-slate-200 bg-slate-50/60">
                  <CardContent className="pt-4 space-y-3">
                    <div className="flex items-center justify-between">
                      <div className="text-sm font-semibold text-slate-700">Student #{index + 1}</div>
                      <Button type="button" variant="ghost" size="sm" onClick={() => removeRosterRow(index)}>
                        {tr("Remove")}
                      </Button>
                    </div>
                    <div className="grid gap-3 md:grid-cols-3">
                      <div className="space-y-1">
                        <Label>Student Name</Label>
                        <Input value={row.student_name} onChange={(e) => updateRoster(index, 'student_name', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>{tr("Phone")}</Label>
                        <Input value={row.student_phone} onChange={(e) => updateRoster(index, 'student_phone', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>Age</Label>
                        <Input type="number" value={row.age} onChange={(e) => updateRoster(index, 'age', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>Guardian Name</Label>
                        <Input value={row.guardian_name} onChange={(e) => updateRoster(index, 'guardian_name', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>Guardian Phone</Label>
                        <Input value={row.guardian_phone} onChange={(e) => updateRoster(index, 'guardian_phone', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>{tr("Payment Status")}</Label>
                        <select
                          className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                          value={row.payment_status}
                          onChange={(e) => updateRoster(index, 'payment_status', e.target.value)}
                        >
                          <option value="unpaid">{tr("Unpaid")}</option>
                          <option value="partial">{tr("Partial")}</option>
                          <option value="paid">{tr("Paid")}</option>
                        </select>
                      </div>
                      <div className="space-y-1">
                        <Label>Payment Note</Label>
                        <Input value={row.payment_note} onChange={(e) => updateRoster(index, 'payment_note', e.target.value)} placeholder="Unpaid - 350" />
                      </div>
                      <div className="space-y-1">
                        <Label>Sort Order</Label>
                        <Input type="number" value={row.sort_order} onChange={(e) => updateRoster(index, 'sort_order', e.target.value)} />
                      </div>
                      <div className="space-y-1">
                        <Label>Social Media</Label>
                        <select
                          className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                          value={row.social_media_flag ? 'yes' : 'no'}
                          onChange={(e) => updateRoster(index, 'social_media_flag', e.target.value === 'yes')}
                        >
                          <option value="no">{tr("No")}</option>
                          <option value="yes">{tr("Yes")}</option>
                        </select>
                      </div>
                    </div>
                    <div className="space-y-1">
                      <Label>Remarks</Label>
                      <Textarea value={row.remarks} onChange={(e) => updateRoster(index, 'remarks', e.target.value)} />
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>
          </div>

          <div className="flex gap-3">
            <Button onClick={handleSubmit}>
              <Save className="mr-2 h-4 w-4" />
              {editingSession?.id ? 'Update Session' : 'Save Session'}
            </Button>
            <Button type="button" variant="outline" onClick={resetForm}>
              {tr("Cancel")}
            </Button>
          </div>
        </CardContent>
        )}
      </Card>

      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg flex items-center gap-2">
            <Users className="h-5 w-5" />
            Existing Sessions
          </CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Date")}</TableHead>
                <TableHead>Class</TableHead>
                <TableHead>{tr("Location")}</TableHead>
                <TableHead>{tr("Staff")}</TableHead>
                <TableHead>Roster</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {sessions.length > 0 ? sessions.map((session: any) => (
                <TableRow key={session.id}>
                  <TableCell>{session.session_date ? String(session.session_date).slice(0, 10) : '-'}</TableCell>
                  <TableCell>
                    <div className="font-medium">{session.class_title}</div>
                    <div className="text-xs text-slate-500">{session.subject}</div>
                  </TableCell>
                  <TableCell>
                    <div>{session.location || '-'}</div>
                    <div className="text-xs text-slate-500">{session.emirate || '-'}</div>
                  </TableCell>
                  <TableCell>{session.staff_label || '-'}</TableCell>
                  <TableCell>
                    <Badge variant="secondary">{Array.isArray(session.roster_entries) ? session.roster_entries.length : 0} students</Badge>
                  </TableCell>
                  <TableCell>
                    <Badge>{session.status || 'scheduled'}</Badge>
                  </TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => handleEdit(session)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={() => handleDelete(session.id)}>
                        <Trash2 className="mr-2 h-4 w-4" />
                        {tr("Delete")}
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              )) : (
                <TableRow>
                  <TableCell colSpan={7} className="text-center text-slate-500">
                    No class sessions found.
                  </TableCell>
                </TableRow>
              )}
            </TableBody>
          </Table>
        </CardContent>
      </Card>
    </div>
  );
}
