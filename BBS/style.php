<?php
// 공통 스타일 (include 해서 사용)
?>
<style>
  :root { color-scheme: light; }
  body { font-family: Arial, sans-serif; padding: 20px; margin: 0; background: #fafafa; }
  .container { max-width: 860px; margin: 0 auto; padding: 20px; }
  h1 { margin: 0 0 8px; }
  .sub { color: #555; margin: 0 0 16px; }
  .topbar { display: flex; gap: 10px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
  .btn { display: inline-block; padding: 10px 12px; border: 1px solid #ccc; background: #fff; border-radius: 8px; text-decoration: none; color: #111; cursor: pointer; }
  .btn:hover { background: #f0f0f0; }
  .btn.danger { border-color: #e5b1b1; }
  .list { margin-top: 16px; background: #fff; border: 1px solid #e7e7e7; border-radius: 12px; overflow: hidden; }
  .item { padding: 14px; border-bottom: 1px solid #eee; }
  .item:last-child { border-bottom: 0; }
  .content { white-space: pre-wrap; line-height: 1.45; }
  .meta { color: #666; font-size: 12px; margin-top: 6px; display: flex; gap: 10px; flex-wrap: wrap; }
  .actions { margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap; }
  form { margin: 0; }
  textarea { width: 100%; min-height: 140px; padding: 12px; border-radius: 10px; border: 1px solid #ccc; resize: vertical; }
  .field { margin-top: 12px; }
  .hint { color: #666; font-size: 12px; margin-top: 6px; }
  .flash { padding: 12px; border-radius: 10px; margin: 12px 0; border: 1px solid #ddd; background: #fff; }
  .flash.ok { border-color: #bfe5bf; background: #f1fff1; }
  .flash.err { border-color: #f0b7b7; background: #fff1f1; }
  .footer { margin-top: 18px; color: #666; font-size: 12px; }
</style>
