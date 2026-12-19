import React, { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';

export const TemplateDebug = () => {
  const [templates, setTemplates] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [authStatus, setAuthStatus] = useState<string>('checking...');

  // Check authentication status first
  useEffect(() => {
    const checkAuth = async () => {
      try {
        const user = await api.apiMe();
        setAuthStatus(`✅ Authenticated as: ${user.name} (${user.email})`);
      } catch (err: any) {
        setAuthStatus(`❌ Not authenticated: ${err.message}`);
      }
    };
    checkAuth();
  }, []);

  const fetchTemplates = async () => {
    setLoading(true);
    setError(null);
    try {
      console.log('🔄 TemplateDebug: Fetching templates...');
      
      // Also test the raw fetch to compare
      console.log('🔄 TemplateDebug: Testing raw fetch...');
      const rawResponse = await fetch('/api/templates', {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'include'
      });
      console.log('📊 TemplateDebug: Raw fetch status:', rawResponse.status);
      const rawData = await rawResponse.json();
      console.log('📊 TemplateDebug: Raw fetch data:', rawData);
      console.log('📊 TemplateDebug: Raw fetch data type:', typeof rawData);
      console.log('📊 TemplateDebug: Raw fetch data.data:', rawData.data);
      console.log('📊 TemplateDebug: Raw fetch data.data length:', rawData.data?.length);

      // Now test with our API service
      const response = await api.listTemplates();
      console.log('📊 TemplateDebug: API service response:', response);
      console.log('📊 TemplateDebug: API service response type:', typeof response);
      console.log('📊 TemplateDebug: API service response length:', response?.length);
      console.log('📊 TemplateDebug: Individual templates:');
      if (Array.isArray(response)) {
        response.forEach((template, index) => {
          console.log(`Template ${index + 1}:`, template);
        });
      }
      
      setTemplates({ raw: rawData, processed: response });
    } catch (err: any) {
      console.error('❌ TemplateDebug: Error:', err);
      setError(err.message || 'Failed to fetch templates');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchTemplates();
  }, []);

  return (
    <div className="p-6 bg-gray-50 rounded-lg border">
      <h3 className="text-lg font-semibold mb-4">Template Data Debug</h3>
      
      <div className="space-y-4">
        {/* Authentication Status */}
        <div className="p-3 bg-blue-50 border border-blue-200 rounded-md">
          <div className="font-semibold text-blue-800">Authentication Status:</div>
          <div className="text-sm text-blue-700 mt-1">{authStatus}</div>
        </div>

        <Button onClick={fetchTemplates} disabled={loading}>
          {loading ? 'Loading...' : 'Refresh Templates'}
        </Button>

        {error && (
          <div className="p-4 bg-red-100 border border-red-300 rounded-md">
            <h4 className="font-semibold text-red-800">Error:</h4>
            <pre className="text-sm text-red-700 mt-1">{error}</pre>
          </div>
        )}

        {templates && (
          <div className="space-y-4">
            {/* Raw API Response */}
            <div className="p-4 bg-blue-100 border border-blue-300 rounded-md">
              <h4 className="font-semibold text-blue-800">Raw API Response:</h4>
              <pre className="text-sm text-blue-700 mt-2 overflow-auto max-h-96">
                {JSON.stringify(templates.raw, null, 2)}
              </pre>
              {templates.raw?.data && (
                <div className="mt-2 text-sm text-blue-600">
                  <strong>Raw templates count: {templates.raw.data.length}</strong>
                </div>
              )}
            </div>

            {/* Processed API Response */}
            <div className="p-4 bg-purple-100 border border-purple-300 rounded-md">
              <h4 className="font-semibold text-purple-800">Processed API Response:</h4>
              <pre className="text-sm text-purple-700 mt-2 overflow-auto max-h-96">
                {JSON.stringify(templates.processed, null, 2)}
              </pre>
              {Array.isArray(templates.processed) && (
                <div className="mt-2 text-sm text-purple-600">
                  <strong>Processed templates count: {templates.processed.length}</strong>
                </div>
              )}
            </div>

            {templates.raw?.data && Array.isArray(templates.raw.data) && (
              <div className="p-4 bg-green-100 border border-green-300 rounded-md">
                <h4 className="font-semibold text-green-800">
                  Raw Templates Found ({templates.raw.data.length}):
                </h4>
                <div className="mt-2 space-y-2">
                  {templates.raw.data.map((template: any, index: number) => (
                    <div key={index} className="p-3 bg-white border border-green-200 rounded">
                      <div className="font-medium">ID: {template.id}</div>
                      <div>Name: {template.name}</div>
                      <div>Language: {template.language}</div>
                      <div>Placeholders: {template.placeholders}</div>
                      {template.body && (
                        <div className="mt-2">
                          <strong>Body:</strong>
                          <div className="text-sm text-gray-600 mt-1">{template.body}</div>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </div>
            )}

            {Array.isArray(templates.processed) && templates.processed.length > 0 && (
              <div className="p-4 bg-orange-100 border border-orange-300 rounded-md">
                <h4 className="font-semibold text-orange-800">
                  Processed Templates Found ({templates.processed.length}):
                </h4>
                <div className="mt-2 space-y-2">
                  {templates.processed.map((template: any, index: number) => (
                    <div key={index} className="p-3 bg-white border border-orange-200 rounded">
                      <div className="font-medium">ID: {template.id}</div>
                      <div>Name: {template.name}</div>
                      <div>Language: {template.language}</div>
                      <div>Placeholders: {template.placeholders}</div>
                      {template.body && (
                        <div className="mt-2">
                          <strong>Body:</strong>
                          <div className="text-sm text-gray-600 mt-1">{template.body}</div>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
        )}

        {templates && (!templates.raw?.data && !templates.processed) && (
          <div className="p-4 bg-yellow-100 border border-yellow-300 rounded-md">
            <div className="font-semibold text-yellow-800">No templates found in response</div>
          </div>
        )}
      </div>
    </div>
  );
};
