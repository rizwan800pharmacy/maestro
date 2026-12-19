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
import { Building2, Edit, Plus, Save, Trash2 } from 'lucide-react';

const emptyForm = () => ({
  name: '',
  slug: '',
  status: 'active',
  timezone: 'Asia/Dubai',
  locale: 'en',
  wa_phone_number_id: '',
  wa_business_account_id: '',
  inbound_keywords_text: '',
  inbound_route_priority: 0,
  is_default: false,
  is_inbound_default: false,
});

export default function CompaniesTab() {
  const [companies, setCompanies] = useState<any[]>([]);
  const [editingCompany, setEditingCompany] = useState<any>(null);
  const [form, setForm] = useState<any>(emptyForm());
  const [showForm, setShowForm] = useState(false);
  const { toast } = useToast();

  const loadCompanies = async () => {
    try {
      const response = await adminApi.listCompanies();
      setCompanies(Array.isArray(response?.data?.data) ? response.data.data : []);
    } catch (error) {
      console.error('Failed to load companies', error);
      setCompanies([]);
      toast({
        title: 'Error',
        description: 'Failed to load companies.',
        variant: 'destructive',
      });
    }
  };

  useEffect(() => {
    loadCompanies();
  }, []);

  const resetForm = () => {
    setEditingCompany(null);
    setForm(emptyForm());
    setShowForm(false);
  };

  const startCreate = () => {
    setEditingCompany(null);
    setForm(emptyForm());
    setShowForm(true);
  };

  const openEdit = (company: any) => {
    setEditingCompany(company);
    setForm({
      name: company.name || '',
      slug: company.slug || '',
      status: company.status || 'active',
      timezone: company.timezone || 'Asia/Dubai',
      locale: company.locale || 'en',
      wa_phone_number_id: company.wa_phone_number_id || '',
      wa_business_account_id: company.wa_business_account_id || '',
      inbound_keywords_text: company.inbound_keywords_text || '',
      inbound_route_priority: company.inbound_route_priority || 0,
      is_default: !!company.is_default,
      is_inbound_default: !!company.is_inbound_default,
    });
    setShowForm(true);
  };

  const saveCompany = async () => {
    if (!form.name.trim() || !form.slug.trim()) return;

    const payload = {
      ...form,
      inbound_route_priority: Number(form.inbound_route_priority || 0),
      is_default: !!form.is_default,
      is_inbound_default: !!form.is_inbound_default,
    };

    try {
      if (editingCompany?.id) {
        await adminApi.updateCompany(editingCompany.id, payload);
      } else {
        await adminApi.createCompany(payload);
      }
      resetForm();
      loadCompanies();
    } catch (error) {
      toast({
        title: 'Save failed',
        description: 'Could not save company.',
        variant: 'destructive',
      });
    }
  };

  const deleteCompany = async (company: any) => {
    if (!confirm(`Delete ${company.name}?`)) return;
    try {
      await adminApi.deleteCompany(company.id);
      loadCompanies();
    } catch (error) {
      toast({
        title: 'Delete failed',
        description: 'Could not delete company. Default company cannot be deleted.',
        variant: 'destructive',
      });
    }
  };

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader className="flex flex-row items-center justify-between space-y-0">
          <div>
            <CardTitle className="text-lg flex items-center gap-2">
              <Building2 className="h-5 w-5" />
              Companies
            </CardTitle>
            <p className="text-sm text-slate-600">Separate brands using the same WhatsApp number with their own catalog and routing keywords.</p>
          </div>
          <Button onClick={startCreate} variant="outline" size="sm">
            <Plus className="mr-2 h-4 w-4" />
            New Company
          </Button>
        </CardHeader>

        {showForm && (
          <CardContent className="space-y-4">
            <div className="grid gap-4 md:grid-cols-3">
              <div className="space-y-2 md:col-span-2">
                <Label>{tr("Name")}</Label>
                <Input value={form.name} onChange={(e) => setForm((p: any) => ({ ...p, name: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>Slug</Label>
                <Input value={form.slug} onChange={(e) => setForm((p: any) => ({ ...p, slug: e.target.value }))} placeholder="afa-main" />
              </div>
              <div className="space-y-2">
                <Label>{tr("Status")}</Label>
                <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.status} onChange={(e) => setForm((p: any) => ({ ...p, status: e.target.value }))}>
                  <option value="active">{tr("Active")}</option>
                  <option value="inactive">{tr("Inactive")}</option>
                  <option value="suspended">Suspended</option>
                </select>
              </div>
              <div className="space-y-2">
                <Label>{tr("Timezone")}</Label>
                <Input value={form.timezone} onChange={(e) => setForm((p: any) => ({ ...p, timezone: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>Locale</Label>
                <Input value={form.locale} onChange={(e) => setForm((p: any) => ({ ...p, locale: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>WhatsApp Phone Number ID</Label>
                <Input value={form.wa_phone_number_id} onChange={(e) => setForm((p: any) => ({ ...p, wa_phone_number_id: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>WhatsApp Business Account ID</Label>
                <Input value={form.wa_business_account_id} onChange={(e) => setForm((p: any) => ({ ...p, wa_business_account_id: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>Routing Priority</Label>
                <Input type="number" value={form.inbound_route_priority} onChange={(e) => setForm((p: any) => ({ ...p, inbound_route_priority: e.target.value }))} />
              </div>
              <div className="space-y-2">
                <Label>Inbound Default</Label>
                <select className="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm" value={form.is_inbound_default ? 'yes' : 'no'} onChange={(e) => setForm((p: any) => ({ ...p, is_inbound_default: e.target.value === 'yes' }))}>
                  <option value="no">{tr("No")}</option>
                  <option value="yes">{tr("Yes")}</option>
                </select>
              </div>
            </div>
            <div className="space-y-2">
              <Label>Inbound Keywords</Label>
              <Textarea value={form.inbound_keywords_text} onChange={(e) => setForm((p: any) => ({ ...p, inbound_keywords_text: e.target.value }))} placeholder="One keyword or phrase per line. Example: fishing, academy, swimming" />
            </div>
            <div className="flex items-center gap-3">
              <Button onClick={saveCompany}>
                <Save className="mr-2 h-4 w-4" />
                {editingCompany?.id ? 'Update Company' : 'Save Company'}
              </Button>
              <Button variant="outline" onClick={resetForm}>{tr("Cancel")}</Button>
            </div>
          </CardContent>
        )}
      </Card>

      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg">Company List</CardTitle>
        </CardHeader>
        <CardContent>
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{tr("Company")}</TableHead>
                <TableHead>WhatsApp</TableHead>
                <TableHead>Routing</TableHead>
                <TableHead>{tr("Status")}</TableHead>
                <TableHead>{tr("Actions")}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {companies.map((company) => (
                <TableRow key={company.id}>
                  <TableCell>
                    <div className="font-medium">{company.name}</div>
                    <div className="text-xs text-slate-500">{company.slug}</div>
                  </TableCell>
                  <TableCell>
                    <div>{company.wa_phone_number_id || '-'}</div>
                    <div className="text-xs text-slate-500">{company.wa_business_account_id || ''}</div>
                  </TableCell>
                  <TableCell>
                    <div className="text-sm">{company.is_inbound_default ? 'Default route' : 'Keyword route'}</div>
                    <div className="text-xs text-slate-500">Priority {company.inbound_route_priority || 0}</div>
                  </TableCell>
                  <TableCell>
                    <div className="flex flex-wrap gap-2">
                      <Badge>{company.status || 'active'}</Badge>
                      {company.is_default && <Badge variant="secondary">Default</Badge>}
                    </div>
                  </TableCell>
                  <TableCell>
                    <div className="flex gap-2">
                      <Button size="sm" variant="outline" onClick={() => openEdit(company)}>
                        <Edit className="mr-2 h-4 w-4" />
                        {tr("Edit")}
                      </Button>
                      <Button size="sm" variant="destructive" onClick={() => deleteCompany(company)}>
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
