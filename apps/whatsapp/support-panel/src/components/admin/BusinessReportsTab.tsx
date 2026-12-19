import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useToast } from '@/hooks/use-toast';
import { BarChart3 } from 'lucide-react';

export default function BusinessReportsTab() {
  const [summary, setSummary] = useState<any>(null);
  const { toast } = useToast();

  const loadSummary = async () => {
    try {
      const res = await adminApi.getBusinessSummary();
      setSummary(res?.data?.data || null);
    } catch (error) {
      console.error('Failed to load business reports', error);
      toast({ title: 'Error', description: 'Failed to load business reports', variant: 'destructive' });
    }
  };

  useEffect(() => {
    loadSummary();
  }, []);

  const totals = summary?.totals || {};

  return (
    <div className="space-y-6">
      <Card className="border-slate-200">
        <CardHeader>
          <CardTitle className="text-lg flex items-center gap-2">
            <BarChart3 className="h-5 w-5" />
            Business Summary
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div className="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
            {[
              ['Open Leads', totals.open_leads || 0],
              ['Won Sales', totals.won_sales || 0],
              ['Bookings', totals.confirmed_bookings || 0],
              ['Upcoming Sessions', totals.upcoming_sessions || 0],
              ['Pending Payments', totals.pending_payments || 0],
              ['Revenue', `AED ${totals.revenue_collected || 0}`],
            ].map(([label, value]) => (
              <div key={label} className="rounded-lg border border-slate-200 bg-white p-4">
                <div className="text-xs uppercase tracking-wide text-slate-500">{label}</div>
                <div className="mt-2 text-2xl font-semibold text-slate-900">{value}</div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>

      <div className="grid gap-6 lg:grid-cols-3">
        <Card className="border-slate-200">
          <CardHeader><CardTitle className="text-lg">Source Performance</CardTitle></CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{tr("Channel")}</TableHead>
                  <TableHead>UTM Source</TableHead>
                  <TableHead>Leads</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {(summary?.source_performance || []).map((row: any, index: number) => (
                  <TableRow key={`${row.source_channel}-${row.utm_source}-${index}`}>
                    <TableCell>{row.source_channel || '-'}</TableCell>
                    <TableCell>{row.utm_source || '-'}</TableCell>
                    <TableCell><Badge>{row.leads_count}</Badge></TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        <Card className="border-slate-200">
          <CardHeader><CardTitle className="text-lg">{tr("Payment Status")}</CardTitle></CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{tr("Status")}</TableHead>
                  <TableHead>{tr("Count")}</TableHead>
                  <TableHead>{tr("Amount")}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {(summary?.payment_status || []).map((row: any) => (
                  <TableRow key={row.status}>
                    <TableCell>{row.status}</TableCell>
                    <TableCell><Badge>{row.count}</Badge></TableCell>
                    <TableCell>AED {row.amount || 0}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        <Card className="border-slate-200">
          <CardHeader><CardTitle className="text-lg">Booking Status</CardTitle></CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{tr("Status")}</TableHead>
                  <TableHead>{tr("Count")}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {(summary?.booking_status || []).map((row: any) => (
                  <TableRow key={row.status}>
                    <TableCell>{row.status}</TableCell>
                    <TableCell><Badge>{row.count}</Badge></TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
