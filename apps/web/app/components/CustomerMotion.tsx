'use client';
import {useEffect} from 'react';
import {usePathname} from 'next/navigation';
import './customer-motion.css';

// Enhance only customer-facing content. If JavaScript or observers are unavailable,
// content remains visible and usable.
export default function CustomerMotion(){
 const pathname=usePathname();
 useEffect(()=>{
  const media=window.matchMedia('(prefers-reduced-motion: reduce)');
  if(media.matches||!('IntersectionObserver' in window))return;
  const selector='.cinematic-inner main section, .cinematic-inner main .m-info-card, .cinematic-inner main .m-catalog-card, .cinematic-inner main .m-blog-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main section, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-info-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-service-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-catalog-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-blog-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-gallery-vehicle, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-location-card, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-contact-branch-list article, .maestro-site:not(.cinematic-home):not(.cinematic-inner) main .m-account-content';
  const pending=new Set<Element>();
  const observer=new IntersectionObserver(entries=>{for(const entry of entries)if(entry.isIntersecting){entry.target.classList.remove('m-motion-pending');entry.target.classList.add('m-motion-visible');pending.delete(entry.target);observer.unobserve(entry.target)}},{threshold:0,rootMargin:'0px 0px -32px 0px'});
  function scan(){document.querySelectorAll(selector).forEach(node=>{if(node.classList.contains('m-motion-observed'))return;node.classList.add('m-motion-observed');const rect=node.getBoundingClientRect();if(rect.top>=window.innerHeight){node.classList.add('m-motion-pending');pending.add(node);observer.observe(node)}else node.classList.add('m-motion-visible')})}
  scan();const changes=new MutationObserver(()=>scan());changes.observe(document.body,{childList:true,subtree:true});
  const reduce=()=>{if(media.matches){pending.forEach(node=>node.classList.remove('m-motion-pending'));pending.clear();observer.disconnect()}};
  media.addEventListener('change',reduce);
  return()=>{changes.disconnect();observer.disconnect();media.removeEventListener('change',reduce);pending.forEach(node=>node.classList.remove('m-motion-pending'))};
 },[pathname]);
 return null;
}
