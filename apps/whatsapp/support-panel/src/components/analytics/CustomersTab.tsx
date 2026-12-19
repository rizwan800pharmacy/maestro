import React, { useState, useEffect } from 'react';
import { Users, UserCheck, UserX } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Pagination, PaginationContent, PaginationItem, PaginationLink, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { adminApi } from '@/services/adminApi';

interface Customer {
  id: number;
  wa_id: string;
  phone_e164: string;
  name: string | null;
  lastname: string | null;
  created_at_local: string;
  blocked: boolean;
  locale: string;
  created_at: string;
  updated_at: string;
  labels: any;
}

interface CustomersTabProps {
  customersData: Customer[];
  dateRange: any;
}

const CustomersTab: React.FC<CustomersTabProps> = ({ customersData, dateRange }) => {
  const [currentCustomers, setCurrentCustomers] = useState<Customer[]>([]);
  const [loading, setLoading] = useState(false);
  const [page, setPage] = useState(1);
  const itemsPerPage = 20;

  // customersData is all customers for summary
  const allCustomers = customersData;

  const formatDate = (date: Date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  };

  useEffect(() => {
    const fetchCustomers = async () => {
      setLoading(true);
      try {
        let startDate = '2025-10-01';
        let endDate = formatDate(new Date());
        if (dateRange?.from) {
          startDate = formatDate(dateRange.from);
          endDate = dateRange?.to ? formatDate(dateRange.to) : startDate;
        }
        console.log('Fetching customers for:', startDate, 'to', endDate);
        const response = await adminApi.getNewContacts(startDate, endDate);
        const contacts = response.data?.data?.grouped_contacts?.flatMap(group => group.contacts || []) || [];
        setCurrentCustomers(contacts);
        setPage(1);
      } catch (error) {
        console.error('Failed to fetch customers:', error);
        setCurrentCustomers([]);
      } finally {
        setLoading(false);
      }
    };

    fetchCustomers();
  }, [dateRange]);

  const allCount = currentCustomers.length;
  const withNameCount = currentCustomers.filter(c => c.name || c.lastname).length;
  const withoutNameCount = allCount - withNameCount;

  const getFullName = (customer: Customer) => {
    if (customer.name && customer.lastname) {
      return `${customer.name} ${customer.lastname}`;
    } else if (customer.name) {
      return customer.name;
    } else if (customer.lastname) {
      return customer.lastname;
    }
    return 'N/A';
  };

  const paginatedCustomers = currentCustomers.slice((page - 1) * itemsPerPage, page * itemsPerPage);

  return (
    <div className="space-y-6">
      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <Card>
          <CardContent className="p-6">
            <div className="flex items-center">
              <Users className="h-4 w-4 text-muted-foreground" />
              <div className="ml-2">
                <p className="text-sm font-medium leading-none">All Customers</p>
                <p className="text-2xl font-bold">{allCount}</p>
              </div>
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardContent className="p-6">
            <div className="flex items-center">
              <UserCheck className="h-4 w-4 text-muted-foreground" />
              <div className="ml-2">
                <p className="text-sm font-medium leading-none">With Name</p>
                <p className="text-2xl font-bold">{withNameCount}</p>
              </div>
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardContent className="p-6">
            <div className="flex items-center">
              <UserX className="h-4 w-4 text-muted-foreground" />
              <div className="ml-2">
                <p className="text-sm font-medium leading-none">Without Name</p>
                <p className="text-2xl font-bold">{withoutNameCount}</p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Customers List */}
      <Card>
        <CardHeader>
          <CardTitle>New Customers</CardTitle>
          <CardDescription>List of customers added in the selected date range</CardDescription>
        </CardHeader>
        <CardContent>
          {loading ? (
            <div className="text-center py-4">Loading...</div>
          ) : currentCustomers.length === 0 ? (
            <div className="text-center py-4">No customers found</div>
          ) : (
            <div className="space-y-4">
              {paginatedCustomers.map((customer) => (
                <div key={customer.id} className="flex items-center justify-between p-4 border rounded-lg">
                  <div className="flex items-center gap-4">
                    <div>
                      <p className="font-medium">{getFullName(customer)}</p>
                      <p className="text-sm text-muted-foreground">{customer.phone_e164}</p>
                    </div>
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge variant={customer.blocked ? 'destructive' : 'secondary'}>
                      {customer.blocked ? 'Blocked' : 'Active'}
                    </Badge>
                    <span className="text-sm text-muted-foreground">{customer.created_at_local}</span>
                  </div>
                </div>
              ))}
            </div>
          )}

          {/* Pagination */}
          {currentCustomers.length > itemsPerPage && (
            <Pagination className="mt-4">
              <PaginationContent>
                <PaginationItem>
                  <PaginationPrevious
                    onClick={() => setPage(Math.max(1, page - 1))}
                    className={page === 1 ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
                  />
                </PaginationItem>
                <PaginationItem>
                  <span className="text-sm text-muted-foreground px-3">
                    Page {page} of {Math.ceil(currentCustomers.length / itemsPerPage)}
                  </span>
                </PaginationItem>
                <PaginationItem>
                  <PaginationNext
                    onClick={() => setPage(Math.min(Math.ceil(currentCustomers.length / itemsPerPage), page + 1))}
                    className={page === Math.ceil(currentCustomers.length / itemsPerPage) ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
                  />
                </PaginationItem>
              </PaginationContent>
            </Pagination>
          )}
        </CardContent>
      </Card>
    </div>
  );
};

export default CustomersTab;