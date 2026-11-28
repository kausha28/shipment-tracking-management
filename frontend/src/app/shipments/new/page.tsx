"use client";
import { useEffect,useMemo,useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import type { Order } from "@/types";

const field="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm";
type FormState = Record<string,string>;
export default function NewShipmentPage(){
  const router=useRouter();
  const [orders,setOrders]=useState<Order[]>([]);
  const [orderId,setOrderId]=useState("");
  const [quantities,setQuantities]=useState<Record<number,number>>({});
  const [createAnother,setCreateAnother]=useState("yes");
  const [form,setForm]=useState<FormState>({recipient_name:"",recipient_email:"",recipient_phone:"",address_line1:"",address_line2:"",city:"",state:"",postal_code:"",country:"IN",package_description:"",weight_kg:"",length_cm:"",width_cm:"",height_cm:"",provider_code:"mock-express",provider_name:"Mock Express",tracking_number:""});
  const [error,setError]=useState("");
  const [saving,setSaving]=useState(false);
  useEffect(()=>{api.eligibleOrders().then(r=>{
    setOrders(r.data);
    const requested=new URLSearchParams(window.location.search).get("order_id");
    if(requested && r.data.some(o=>String(o.id)===requested)) choose(requested,r.data);
  }).catch(e=>setError(e.message));},[]);
  const selected=orders.find(o=>String(o.id)===orderId);
  const selectedLines=selected?.items||[];
  const selectedQuantity=useMemo(()=>Object.values(quantities).reduce((sum,n)=>sum+n,0),[quantities]);
  function choose(id:string,source=orders){
    setOrderId(id);
    const o=source.find(x=>String(x.id)===id);
    if(o){
      setForm(f=>({...f,recipient_name:o.customer_name,recipient_email:o.customer_email,recipient_phone:o.customer_phone,address_line1:o.shipping_address_line1,address_line2:o.shipping_address_line2||"",city:o.shipping_city,state:o.shipping_state,postal_code:o.shipping_postal_code,country:o.shipping_country}));
      setQuantities(Object.fromEntries((o.items||[]).map(item=>[item.id,0])));
    }
  }
  function update(key:string,value:string){setForm(f=>({...f,[key]:value}));}
  function setQty(id:number,value:string,max:number){const parsed=Math.max(0,Math.min(max,Number.parseInt(value||"0",10)||0));setQuantities(q=>({...q,[id]:parsed}));}
  async function submit(e:React.FormEvent){
    e.preventDefault();setSaving(true);setError("");
    try{
      const items=selectedLines.filter(item=>(quantities[item.id]||0)>0).map(item=>({order_item_id:item.id,quantity:quantities[item.id]}));
      if(!items.length) throw new Error("Select at least one item and quantity for this shipment.");
      const body={...form,order_id:Number(orderId),items,create_another_shipment:createAnother==="yes",weight_kg:form.weight_kg||null,length_cm:form.length_cm||null,width_cm:form.width_cm||null,height_cm:form.height_cm||null};
      const r=await api.createShipment(body);
      const remaining=selectedLines.reduce((sum,item)=>sum+Math.max(0,item.remaining_quantity-(quantities[item.id]||0)),0);
      if(createAnother==="yes" && remaining>0) router.push(`/shipments/new?order_id=${orderId}`);
      else router.push(`/shipments/${r.data.id}`);
    }catch(err){setError(err instanceof Error?err.message:"Unable to create shipment");}finally{setSaving(false);}
  }
  return <div className="mx-auto max-w-4xl space-y-6">
    <div><Link href="/shipments" className="text-sm font-medium text-brand">← Back to shipments</Link><h1 className="mt-3 text-2xl font-bold">Create shipment</h1><p className="mt-1 text-sm text-slate-500">Choose exactly which order items and quantities belong in this parcel. Remaining quantities can go into another shipment.</p></div>
    {error&&<div className="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">{error}</div>}
    <form onSubmit={submit} className="space-y-5">
      <section className="rounded-xl border bg-white p-5"><h2 className="font-semibold">1. Select processed order</h2><p className="mb-4 mt-1 text-xs text-slate-500">Only processed orders with remaining unallocated quantities are shown.</p><select required value={orderId} onChange={e=>choose(e.target.value)} className={field}><option value="">Choose an order</option>{orders.map(o=><option key={o.id} value={o.id}>{o.order_number} · {o.customer_name} · {o.shipping_city}</option>)}</select>{orders.length===0&&<p className="mt-2 text-xs text-amber-700">No processed orders with remaining items. Seed the database or process an order first.</p>}</section>
      {selected&&<section className="rounded-xl border bg-white p-5"><div className="mb-4 flex flex-wrap items-start justify-between gap-2"><div><h2 className="font-semibold">2. Items in this shipment</h2><p className="mt-1 text-xs text-slate-500">Enter the quantity to ship now. You cannot exceed the remaining quantity.</p></div><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">{selectedQuantity} item units selected</span></div><div className="overflow-x-auto"><table className="w-full min-w-[560px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-3 py-2">Product</th><th className="px-3 py-2">SKU</th><th className="px-3 py-2">Ordered</th><th className="px-3 py-2">Remaining</th><th className="px-3 py-2">Ship now</th></tr></thead><tbody className="divide-y">{selectedLines.map(item=><tr key={item.id}><td className="px-3 py-3 font-medium">{item.product_name}</td><td className="px-3 py-3 text-slate-500">{item.sku}</td><td className="px-3 py-3">{item.quantity}</td><td className="px-3 py-3">{item.remaining_quantity}</td><td className="px-3 py-3"><input aria-label={`Quantity of ${item.product_name} to ship`} type="number" min="0" max={item.remaining_quantity} step="1" value={quantities[item.id]||0} onChange={e=>setQty(item.id,e.target.value,item.remaining_quantity)} className="w-24 rounded-lg border border-slate-200 px-2 py-1.5"/></td></tr>)}</tbody></table></div><p className="mt-3 text-xs text-slate-500">Quantities already allocated to previous shipments cannot be selected again.</p></section>}
      <section className="rounded-xl border bg-white p-5"><h2 className="mb-4 font-semibold">3. Recipient and delivery address</h2><div className="grid gap-4 sm:grid-cols-2">{[["recipient_name","Recipient name"],["recipient_email","Email"],["recipient_phone","Phone"],["address_line1","Address line 1"],["address_line2","Address line 2"],["city","City"],["state","State"],["postal_code","Postal code"],["country","Country code (e.g. IN)"]].map(([key,label])=><label key={key} className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input required={!['recipient_email','address_line2'].includes(key)} type={key==="recipient_email"?"email":"text"} value={form[key]} onChange={e=>update(key,e.target.value)} className={field}/></label>)}</div></section>
      <section className="rounded-xl border bg-white p-5"><h2 className="mb-4 font-semibold">4. Package details</h2><div className="grid gap-4 sm:grid-cols-2">{[["package_description","Package description"],["weight_kg","Weight (kg)"],["length_cm","Length (cm)"],["width_cm","Width (cm)"],["height_cm","Height (cm)"]].map(([key,label])=><label key={key} className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input type={key==="package_description"?"text":"number"} min="0.01" step="0.01" value={form[key]} onChange={e=>update(key,e.target.value)} className={field}/></label>)}</div></section>
      <section className="rounded-xl border bg-white p-5"><h2 className="mb-4 font-semibold">5. Shipping provider and tracking</h2><div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium">Provider<select value={form.provider_code} onChange={e=>{update("provider_code",e.target.value);update("provider_name",e.target.value==="mock-express"?"Mock Express":"Demo Logistics")}} className={field}><option value="mock-express">Mock Express</option><option value="demo-logistics">Demo Logistics</option></select></label><label className="space-y-1.5 text-sm font-medium">Provider name<input required value={form.provider_name} onChange={e=>update("provider_name",e.target.value)} className={field}/></label><label className="space-y-1.5 text-sm font-medium sm:col-span-2">Tracking number<input required value={form.tracking_number} onChange={e=>update("tracking_number",e.target.value)} placeholder="e.g. MOCK-TRK-10001" className={field}/></label></div></section>
      <section className="rounded-xl border bg-white p-5"><h2 className="font-semibold">6. After saving this shipment</h2><p className="mt-1 text-sm text-slate-500">Would you like to create another shipment for the remaining items in this order?</p><div className="mt-3 flex flex-col gap-3 sm:flex-row"><label className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 sm:flex-1 ${createAnother==="yes"?"border-brand bg-blue-50":"border-slate-200"}`}><input type="radio" name="create_another" value="yes" checked={createAnother==="yes"} onChange={e=>setCreateAnother(e.target.value)} className="mt-1"/><span><strong className="block text-sm">Yes, create another shipment</strong><span className="text-xs text-slate-500">Open a new shipment form with the remaining item quantities.</span></span></label><label className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 sm:flex-1 ${createAnother==="no"?"border-brand bg-blue-50":"border-slate-200"}`}><input type="radio" name="create_another" value="no" checked={createAnother==="no"} onChange={e=>setCreateAnother(e.target.value)} className="mt-1"/><span><strong className="block text-sm">No, finish for now</strong><span className="text-xs text-slate-500">Return to shipment details. Remaining items stay available for a later shipment.</span></span></label></div></section>
      <div className="flex justify-end gap-3"><Link href="/shipments" className="rounded-lg border bg-white px-4 py-2.5 text-sm font-semibold">Cancel</Link><button disabled={saving||!orderId||selectedQuantity===0} className="rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{saving?"Creating…":"Create shipment"}</button></div>
    </form>
  </div>;
}
