import type { DashboardData, Order, Paginated, Shipment } from "@/types";
const API_URL = process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1";
async function request<T>(path:string, init?:RequestInit):Promise<T> {
  const response = await fetch(`${API_URL}${path}`, { ...init, headers: { Accept:"application/json", "Content-Type":"application/json", ...init?.headers }, cache:"no-store" });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    const message = payload.message || Object.values(payload.errors || {}).flat().join(" ") || "Request failed";
    throw new Error(String(message));
  }
  return payload as T;
}
async function exportShipments(params:string):Promise<void> {
  const response = await fetch(`${API_URL}/shipments/export?${params}`, { headers:{Accept:"text/csv"}, cache:"no-store" });
  if (!response.ok) {
    const payload = await response.json().catch(() => ({}));
    throw new Error(payload.message || "Unable to export shipments");
  }
  const blob = await response.blob();
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = `shipments-${new Date().toISOString().slice(0,10)}.csv`;
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();
  URL.revokeObjectURL(url);
}
export const api = {
  dashboard: () => request<{data:DashboardData}>("/dashboard"),
  shipments: (params:string) => request<Paginated<Shipment>>(`/shipments?${params}`),
  exportShipments,
  shipment: (id:string) => request<{data:Shipment}>(`/shipments/${id}`),
  refresh: (id:number) => request<{data:Shipment;message:string}>(`/shipments/${id}/refresh`, {method:"POST"}),
  eligibleOrders: () => request<{data:Order[]}>("/orders/eligible"),
  createShipment: (body:Record<string,unknown>) => request<{data:Shipment;message:string}>("/shipments", {method:"POST", body:JSON.stringify(body)}),
};
