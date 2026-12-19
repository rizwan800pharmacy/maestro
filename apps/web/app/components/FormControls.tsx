'use client';

import { AlertCircle, CheckCircle2, Info, TriangleAlert, X } from 'lucide-react';
import { PhoneInput as InternationalPhoneInput } from 'react-international-phone';
import { useState } from 'react';

type PhoneInputProps = {
  name: string;
  defaultValue?: string;
  required?: boolean;
  readOnly?: boolean;
  value?: string;
  onChange?: (value: string) => void;
  ar?: boolean;
};

export function PhoneInput({ name, defaultValue = '', required = false, readOnly = false, value, onChange, ar = false }: PhoneInputProps) {
  const [phone, setPhone] = useState(defaultValue);
  return <div className="phone-field" dir="ltr">
    <InternationalPhoneInput
      defaultCountry="ae"
      preferredCountries={['ae', 'sa', 'om', 'bh', 'qa', 'kw']}
      value={value ?? phone}
      onChange={(next) => { setPhone(next); onChange?.(next); }}
      name={name}
      required={required}
      forceDialCode
      disableCountryGuess={false}
      hideDropdown={readOnly}
      inputProps={{ readOnly, autoComplete: 'tel', 'aria-label': ar ? 'رقم الهاتف مع رمز الدولة' : 'Mobile number with country code' }}
      countrySelectorStyleProps={{ buttonClassName: 'phone-country-button', dropdownStyleProps: { className: 'phone-country-menu' } }}
      inputClassName="phone-number-input"
      className="phone-input"
    />
  </div>;
}

type NoticeProps = { message: string; tone?: 'success' | 'error' | 'warning' | 'info'; onDismiss?: () => void; className?: string };

export function Notice({ message, tone = 'info', onDismiss, className = '' }: NoticeProps) {
  const Icon = tone === 'success' ? CheckCircle2 : tone === 'error' ? AlertCircle : tone === 'warning' ? TriangleAlert : Info;
  return <div className={`app-notice ${tone} ${className}`} role={tone === 'error' ? 'alert' : 'status'}>
    <Icon aria-hidden="true" />
    <span>{message}</span>
    {onDismiss && <button type="button" aria-label="Dismiss notification" onClick={onDismiss}><X /></button>}
  </div>;
}
