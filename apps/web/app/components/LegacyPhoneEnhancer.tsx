'use client';

import { useEffect } from 'react';

const codes = [
  ['🇦🇪', '+971', 'United Arab Emirates'], ['🇸🇦', '+966', 'Saudi Arabia'],
  ['🇴🇲', '+968', 'Oman'], ['🇧🇭', '+973', 'Bahrain'], ['🇶🇦', '+974', 'Qatar'],
  ['🇰🇼', '+965', 'Kuwait'], ['🇮🇳', '+91', 'India'], ['🇵🇰', '+92', 'Pakistan'],
  ['🇬🇧', '+44', 'United Kingdom'], ['🇺🇸', '+1', 'United States'],
];

/** Upgrades older admin forms while they are mounted in drawers. */
export function LegacyPhoneEnhancer() {
  useEffect(() => {
    const enhance = () => document.querySelectorAll<HTMLInputElement>('input[name*="phone"], input[name*="mobile"]').forEach((input) => {
      if (input.type === 'hidden' || input.closest('.phone-field') || input.dataset.phoneEnhanced) return;
      input.dataset.phoneEnhanced = 'true';
      const originalName = input.name;
      const originalValue = input.value;
      const match = [...codes].sort((a, b) => b[1].length - a[1].length).find((entry) => originalValue.startsWith(entry[1]));
      const wrapper = document.createElement('div');
      wrapper.className = 'phone-field';
      const row = document.createElement('div');
      row.className = 'phone-input';
      const select = document.createElement('select');
      select.setAttribute('aria-label', 'Country calling code');
      codes.forEach(([flag, code, country]) => select.add(new Option(`${flag} ${code} · ${country}`, code)));
      select.value = match?.[1] ?? '+971';
      input.value = match ? originalValue.slice(match[1].length) : originalValue.replace(/^\+/, '');
      input.name = `${originalName}_national`;
      input.type = 'tel';
      input.inputMode = 'tel';
      input.placeholder = '50 123 4567';
      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = originalName;
      const sync = () => { hidden.value = `${select.value}${input.value.replace(/\D/g, '').replace(/^0+/, '')}`; };
      select.addEventListener('change', sync);
      input.addEventListener('input', sync);
      sync();
      input.parentNode?.insertBefore(wrapper, input);
      wrapper.append(row, hidden);
      row.append(select, input);
    });
    enhance();
    const observer = new MutationObserver(enhance);
    observer.observe(document.body, { childList: true, subtree: true });
    return () => observer.disconnect();
  }, []);
  return null;
}
