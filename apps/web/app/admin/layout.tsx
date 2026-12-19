'use client';
import '../globals.css';
import {useEffect,useState,Suspense} from 'react';
import BackofficeNav from '../components/BackofficeNav';
export default function AdminLayout({children}:{children:React.ReactNode}){const [ready,setReady]=useState(false);useEffect(()=>{const saved=sessionStorage.getItem('maestro-session')||sessionStorage.getItem('logisti-cms-session');if(!saved){location.replace('/operations');return;}sessionStorage.setItem('maestro-session',saved);sessionStorage.setItem('logisti-cms-session',saved);setReady(true);},[]);if(!ready)return null;return <div className="admin-unified-layout"><Suspense><BackofficeNav/></Suspense><div className="admin-unified-content">{children}</div></div>}
