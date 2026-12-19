const r=t=>{const n=new Date,o=new Date(n.getTime()-24*60*60*1e3);return t==null?void 0:t.some(e=>(e==null?void 0:e.type)==="received"&&new Date(e.created_at)>=o)};export{r as canSendMessage};
