'use client';

import { useEffect, useRef } from 'react';

type PlaceComponent = { long_name: string; types: string[] };
type Place = { formatted_address?: string; address_components?: PlaceComponent[] };

declare global {
  interface Window {
    google?: {
      maps?: {
        places?: {
          Autocomplete: new (
            input: HTMLInputElement,
            options: Record<string, unknown>,
          ) => {
            addListener: (event: string, callback: () => void) => void;
            getPlace: () => Place;
          };
        };
      };
    };
  }
}

export function LocationAutocomplete({
  value,
  onChange,
  placeholder = 'City, area or address',
}: {
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
}) {
  const inputRef = useRef<HTMLInputElement>(null);
  const onChangeRef = useRef(onChange);
  onChangeRef.current = onChange;

  useEffect(() => {
    const key = process.env.NEXT_PUBLIC_GOOGLE_MAPS_API_KEY;
    if (!key || !inputRef.current) return;

    const attach = () => {
      if (!inputRef.current || !window.google?.maps?.places) return;
      const autocomplete = new window.google.maps.places.Autocomplete(inputRef.current, {
        fields: ['formatted_address', 'address_components'],
        types: ['geocode'],
      });
      autocomplete.addListener('place_changed', () => {
        const place = autocomplete.getPlace();
        const locality = place.address_components?.find((component) =>
          component.types.some((type) => ['locality', 'administrative_area_level_2', 'administrative_area_level_1'].includes(type)),
        );
        onChangeRef.current(locality?.long_name ?? place.formatted_address ?? '');
      });
    };

    if (window.google?.maps?.places) {
      attach();
      return;
    }

    const existing = document.querySelector<HTMLScriptElement>('script[data-logisti-google-places]');
    if (existing) {
      existing.addEventListener('load', attach, { once: true });
      return () => existing.removeEventListener('load', attach);
    }

    const script = document.createElement('script');
    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places`;
    script.async = true;
    script.defer = true;
    script.dataset.logistiGooglePlaces = 'true';
    script.addEventListener('load', attach, { once: true });
    document.head.appendChild(script);
    return () => script.removeEventListener('load', attach);
  }, []);

  return (
    <input
      ref={inputRef}
      type="search"
      value={value}
      onChange={(event) => onChange(event.target.value)}
      placeholder={placeholder}
      autoComplete="off"
    />
  );
}
