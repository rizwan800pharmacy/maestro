import type { ButtonHTMLAttributes, ReactNode } from 'react';
export function Button({children,variant='primary',...props}:ButtonHTMLAttributes<HTMLButtonElement>&{variant?:'primary'|'secondary'|'plain'}) { return <button className={`button ${variant}`} {...props}>{children}</button> }
export function Badge({children,tone='blue'}:{children:ReactNode;tone?:'blue'|'green'|'amber'}) {return <span className={`badge ${tone}`}>{children}</span>}
export function EmptyState({reset}:{reset:()=>void}){return <div className="empty"><h2>No warehouses match your requirements</h2><p>Try another location or a smaller storage quantity.</p><Button onClick={reset} variant="secondary">Reset filters</Button></div>}
