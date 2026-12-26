import Link from "next/link";
export default function StoreBrand() {
  return <Link href="/" className="store-brand" aria-label="THLTW Market, trang chủ">
    <svg viewBox="0 0 42 42" width="42" height="42" aria-hidden="true">
      <rect width="42" height="42" rx="13" fill="#174c40"/>
      <path d="m10 15 11-6 11 6-11 6-11-6Z" fill="#d5edab"/>
      <path d="M10 19l11 6 11-6v6l-11 7-11-7v-6Z" fill="#a8d775"/>
      <path d="m21 25 11-6v6l-11 7v-7Z" fill="#72b456"/>
    </svg>
    <span><strong>THLTW</strong><small>MARKET</small></span>
  </Link>;
}
