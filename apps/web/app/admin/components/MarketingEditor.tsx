'use client';
import { useEffect, useRef } from 'react';

export function MarketingEditor({value, onChange}: {value: string; onChange: (value: string) => void}) {
  const editor = useRef<HTMLDivElement>(null);
  useEffect(() => { if (editor.current && editor.current.innerText !== value) editor.current.innerText = value; }, [value]);
  function format(command: string) { editor.current?.focus(); document.execCommand(command); if (editor.current) onChange(editor.current.innerText); }
  return <div><div className="button-row"><button type="button" className="button secondary" onMouseDown={e=>e.preventDefault()} onClick={()=>format('bold')}><b>Bold</b></button><button type="button" className="button secondary" onMouseDown={e=>e.preventDefault()} onClick={()=>format('italic')}><i>Italic</i></button><button type="button" className="button secondary" onMouseDown={e=>e.preventDefault()} onClick={()=>format('insertUnorderedList')}>List</button></div><div ref={editor} contentEditable suppressContentEditableWarning role="textbox" aria-label="Message body" aria-multiline="true" onInput={e=>onChange(e.currentTarget.innerText)} style={{minHeight:180, padding:14, border:'1px solid #cbd5e1', borderRadius:8, whiteSpace:'pre-wrap'}} /><p>Social platforms receive plain text; formatting may not appear in published posts.</p><input type="hidden" name="body" value={value}/></div>;
}
