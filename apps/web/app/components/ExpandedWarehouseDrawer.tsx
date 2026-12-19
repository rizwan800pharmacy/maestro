'use client';

import { FormEvent } from 'react';
import { Building2, MapPin, PackageCheck, Ruler, ShieldCheck, WalletCards, X } from 'lucide-react';
import { PhoneInput } from './FormControls';
import { CountryCityFields } from './CountryCityFields';

type Item = Record<string, string | number | boolean | string[] | null>;
type Option = [string, string];
export type WarehouseOptions = Record<string, Array<{ key: string; label: string }>>;

const storageCategories: Option[] = [['cool', 'Cool'], ['frozen', 'Frozen'], ['bonded', 'Bonded'], ['high_value', 'High value'], ['pharmaceutical', 'Pharmaceutical'], ['open_yard', 'Open yard'], ['chemicals', 'Chemicals'], ['food_beverage', 'Food & beverages'], ['general_goods', 'General goods']];
const carrierTypes: Option[] = [['bulk_break_bulk', 'Bulk & break bulk'], ['fcl_20_standard', 'FCL 20ft standard'], ['fcl_40_standard', 'FCL 40ft standard'], ['fcl_40_high_cube', 'FCL 40ft high cube'], ['fcl_20_refrigerated', 'FCL 20ft refrigerated'], ['fcl_40_refrigerated', 'FCL 40ft refrigerated'], ['lcl_total_cbm', 'LCL by total CBM'], ['lcl_total_kg', 'LCL by total kg'], ['lcl_unit_cbm', 'LCL by unit CBM'], ['lcl_unit_kg', 'LCL by unit kg']];
const serviceOptions: Option[] = [['unload_20ft', 'Unload 20ft container'], ['unload_40ft', 'Unload 40ft container'], ['box_picking', 'Box picking'], ['palletizing', 'Palletizing'], ['wrapping', 'Wrapping'], ['transport', 'Transport'], ['cross_docking', 'Cross docking']];
const securityOptions: Option[] = [['cctv','CCTV surveillance'],['fire_alarm','Fire alarm'],['burglar_alarm','Burglar protection'],['access_control','Controlled access'],['guarded_gate','Guarded gate'],['perimeter_fence','Perimeter fencing']];
const certificationOptions: Option[] = [['civil_defence','Civil Defence approval'],['haccp','HACCP'],['iso_9001','ISO 9001'],['iso_22000','ISO 22000'],['gdp','GDP'],['municipality_food','Food authority approval'],['customs_bonded','Customs bonded licence']];

export function ExpandedWarehouseDrawer({ item, close, save, busy, options = {} }: { item: Item | null; close: () => void; save: (event: FormEvent<HTMLFormElement>) => void; busy: boolean; options?: WarehouseOptions }) {
  const selected = (key: string, value: string) => Array.isArray(item?.[key]) && (item?.[key] as string[]).includes(value);
  const value = (key: string) => String(item?.[key] ?? '');
  const checked = (key: string) => Boolean(item?.[key]);
  const list = (group: string, fallback: Option[]): Option[] => options[group]?.map(option => [option.key, option.label]) ?? fallback;

  return <div className="cms-drawer-backdrop" onMouseDown={event => { if (event.target === event.currentTarget) close(); }}><aside className="cms-drawer warehouse-drawer"><header><div><span className="kicker">WAREHOUSE WIZARD</span><h2>{item ? 'Edit warehouse' : 'Add warehouse capacity'}</h2></div><button type="button" onClick={close}><X /></button></header><form className="warehouse-form" onSubmit={save}>
    <FormSection icon={Building2} title="Warehouse identity" text="Name the facility and describe the operation customers will receive.">
      {!item && <label>Reference<input name="reference" required placeholder="WH-DXB-001" /></label>}
      <label>Warehouse name<input name="name" defaultValue={value('name')} required /></label>
      <label className="wide">Description<textarea name="description" defaultValue={value('description')} rows={4} placeholder="Facility, permitted goods, operating model and key advantages" /></label>
      <OptionSelect label="Primary storage format" name="storage_type" options={list('storage_type', [['ambient','Ambient'],['cold','Cold'],['frozen','Frozen'],['open_yard','Open yard'],['fulfilment','Fulfilment']])} value={value('storage_type') || 'ambient'} />
      <OptionSelect label="Operating model" name="operation_type" options={list('operation_type', [['leasing','Space leasing'],['logistics','Managed logistics'],['both','Both']])} value={value('operation_type') || 'leasing'} />
    </FormSection>

    <FormSection icon={MapPin} title="Location and contact" text="Use the full operational address. Coordinates remain optional until map selection is connected.">
      <CountryCityFields options={options} defaultCountry={value('country')||'AE'} defaultCity={value('city')} className="geography-fields wide" />
      <label>State / region<input name="emirate" defaultValue={value('emirate')} required placeholder="State, province or region" /></label>
      <label className="wide">Street address<input name="address" defaultValue={value('address')} maxLength={500} placeholder="Building, street and industrial area" /></label>
      <label>Latitude<input name="latitude" type="number" min="-90" max="90" step="0.0000001" defaultValue={value('latitude')} /></label><label>Longitude<input name="longitude" type="number" min="-180" max="180" step="0.0000001" defaultValue={value('longitude')} /></label>
      <label className="wide">Warehouse contact number<PhoneInput name="contact_phone" defaultValue={value('contact_phone')} /></label>
    </FormSection>

    <FormSection icon={Ruler} title="Dimensions and capacity" text="The capacity fields drive availability; physical dimensions give customers the operating context.">
      <label>Total bookable capacity (sqm)<input name="total_capacity_sqm" type="number" min="1" step="0.01" defaultValue={value('total_capacity_sqm')} required /></label><label>Available capacity (sqm)<input name="available_capacity_sqm" type="number" min="0" step="0.01" defaultValue={value('available_capacity_sqm')} required /></label>
      <UnitField label="Warehouse area" name="warehouse_area" unitName="warehouse_area_unit" units={list('area_unit', [['sqm', 'sqm'], ['sq_ft', 'sq ft']])} item={item} />
      <UnitField label="Clear height" name="clear_height" unitName="clear_height_unit" units={list('height_unit', [['meter', 'metres'], ['foot', 'feet']])} item={item} />
      <UnitField label="Open storage area" name="open_storage_area" unitName="open_storage_area_unit" units={list('area_unit', [['sqm', 'sqm'], ['sq_ft', 'sq ft']])} item={item} />
      <label>Pallet positions<input name="pallet_positions" type="number" min="0" defaultValue={value('pallet_positions')} /></label><label>Loading docks<input name="loading_docks" type="number" min="0" defaultValue={value('loading_docks')} /></label><label>Operating hours<input name="operating_hours" defaultValue={value('operating_hours')} placeholder="24/7 or Sun–Thu 08:00–18:00" /></label>
    </FormSection>

    <FormSection icon={WalletCards} title="Rates and charges" text="Rates remain indicative until a quotation is issued for a customer requirement.">
      <label>Indicative rent (AED)<input name="indicative_rate" type="number" min="0" step="0.01" defaultValue={value('indicative_rate')} /></label><OptionSelect label="Billing period" name="rate_period" options={list('rate_period', [['day','Per day'],['week','Per week'],['month','Per month'],['year','Per year']])} value={value('rate_period') || 'month'} />
      <OptionSelect label="Price unit" name="price_unit" options={list('price_unit', [['sqm','Per sqm'],['sq_ft','Per sq ft'],['pallet','Per pallet'],['cbm','Per CBM']])} value={value('price_unit') || 'sqm'} /><label>Inbound movement charge (AED)<input name="inbound_handling_fee" type="number" min="0" step="0.01" defaultValue={value('inbound_handling_fee') || value('handling_fee') || '0'} /></label><label>Outbound movement charge (AED)<input name="outbound_handling_fee" type="number" min="0" step="0.01" defaultValue={value('outbound_handling_fee') || value('handling_fee') || '0'} /></label><label>Other charges (AED)<input name="other_charges" type="number" min="0" step="0.01" defaultValue={value('other_charges') || '0'} /></label>
    </FormSection>

    <FormSection icon={PackageCheck} title="Goods and services" text="Select every category, carrier type and value-added service supported at this facility.">
      <CheckboxGroup title="Storage categories" name="storage_categories" options={list('storage_category', storageCategories)} selected={selected} />
      <CheckboxGroup title="Carrier and load types" name="carrier_types" options={list('carrier_type', carrierTypes)} selected={selected} />
      <CheckboxGroup title="Operational services" name="services" options={list('service', serviceOptions)} selected={selected} />
    </FormSection>

    <FormSection icon={ShieldCheck} title="Facility controls" text="These controls help operations review listing suitability and compliance evidence.">
      <div className="warehouse-toggle-grid wide"><Toggle name="air_conditioned" label="Air conditioned" defaultChecked={checked('air_conditioned')} /><Toggle name="fire_safety_system" label="Fire safety system" defaultChecked={checked('fire_safety_system')} /><Toggle name="security_24_7" label="24/7 security" defaultChecked={checked('security_24_7')} /><Toggle name="backup_power" label="Backup power" defaultChecked={checked('backup_power')} /></div>
      <CheckboxGroup title="Security controls" name="security_features" options={list('security_feature', securityOptions)} selected={selected} />
      <CheckboxGroup title="Certifications and approvals" name="certifications" options={list('certification', certificationOptions)} selected={selected} />
      <label className="wide">Warehouse image URLs<textarea name="image_urls" defaultValue={Array.isArray(item?.image_urls)?(item.image_urls as string[]).join('\n'):''} rows={4} placeholder="One HTTPS image URL per line" /></label>
      <label className="wide">Warehouse video URLs<textarea name="video_urls" defaultValue={Array.isArray(item?.video_urls)?(item.video_urls as string[]).join('\n'):''} rows={3} placeholder="One HTTPS MP4 or streaming URL per line" /></label>
      <label className="wide">Supplier booking terms and conditions<textarea name="supplier_terms" defaultValue={value('supplier_terms')} rows={5} placeholder="Conditions customers must accept before payment (access, insurance, notice periods, liability, etc.)" /></label>
      <Toggle name="installments_enabled" label="Allow customer installment requests" defaultChecked={checked('installments_enabled')} />
      <label>Maximum installments<input name="max_installments" type="number" min="1" max="24" defaultValue={value('max_installments') || '1'} /></label>
      <label>Minimum first payment (%)<input name="minimum_deposit_percent" type="number" min="1" max="100" step="1" defaultValue={value('minimum_deposit_percent') || '100'} /></label>
      {!item && <label className="wide">Save action<select name="submit_for_review"><option value="false">Save private draft</option><option value="true">Submit for review</option></select></label>}
      <p className="inline-notice wide">Use approved media-library or CDN URLs. Trade licences and certificate files remain in the governed documents workflow.</p>
    </FormSection>
    <footer className="warehouse-form-actions"><button type="button" className="button secondary" onClick={close}>Cancel</button><button className="button primary" disabled={busy}>{busy ? 'Saving…' : item ? 'Save changes' : 'Save warehouse'}</button></footer>
  </form></aside></div>;
}

function FormSection({ icon: Icon, title, text, children }: { icon: typeof Building2; title: string; text: string; children: React.ReactNode }) { return <fieldset className="warehouse-form-section"><legend><span><Icon /></span><span><b>{title}</b><small>{text}</small></span></legend><div className="warehouse-fields">{children}</div></fieldset>; }
function UnitField({ label, name, unitName, units, item }: { label: string; name: string; unitName: string; units: Option[]; item: Item | null }) { return <label>{label}<div className="unit-field"><input name={name} type="number" min="0" step="0.01" defaultValue={String(item?.[name] ?? '')} /><select name={unitName} defaultValue={String(item?.[unitName] ?? units[0][0])}>{units.map(([key, text]) => <option key={key} value={key}>{text}</option>)}</select></div></label>; }
function CheckboxGroup({ title, name, options, selected }: { title: string; name: string; options: Option[]; selected: (key: string, value: string) => boolean }) { return <fieldset className="warehouse-check-group wide"><legend>{title}</legend><div>{options.map(([value, label]) => <label key={value}><input type="checkbox" name={name} value={value} defaultChecked={selected(name, value)} />{label}</label>)}</div></fieldset>; }
function Toggle({ name, label, defaultChecked }: { name: string; label: string; defaultChecked: boolean }) { return <label className="warehouse-toggle"><input type="checkbox" name={name} value="1" defaultChecked={defaultChecked} /><span>{label}</span></label>; }
function OptionSelect({label,name,options,value}:{label:string;name:string;options:Option[];value:string}){return <label>{label}<select name={name} defaultValue={value}>{options.map(([key,text])=><option key={key} value={key}>{text}</option>)}</select></label>}
