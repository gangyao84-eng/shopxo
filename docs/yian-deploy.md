# 私有化部署（测试环境）

1. Linux 安装 Docker Engine 和 Compose v2，克隆 feature/yian-partner-v1 分支。
2. 在仓库根目录执行 cp deploy/yian/env.example .env，填写两组不同的随机字母数字密码（建议 openssl rand -hex 24），不要提交 .env。
3. 执行 docker compose -f compose.yian.yaml up -d --build。
4. 本机浏览器访问 http://127.0.0.1:8080/install.php；远程服务器用 SSH 端口转发，不直接公开安装页面。
5. 安装数据库：服务器 db，端口 3306，库名 shopxo，账号 shopxo，密码为 .env 中 YIAN_DB_PASSWORD，前缀 sxo_。创建独立强密码管理员，记录安装器生成的后台入口。
6. 后台设置品牌、商品分类、注册审核、用户名注册、验证码、对公转账（关闭线下自动推进），上架一个测试产品。产品使用指南内填 HTTPS 资料链接。
7. 执行验收清单：docs/yian-partner-v1.md。正式开放前启用 HTTPS 反向代理、限制安装入口、设置备份、检查后台权限和所有绕过入口。

## 持久化及升级
- app_data 保存整套安装目录（包括配置、附件、运行时及生成入口），db_data 保存 MySQL 数据。镜像重建不会自动覆盖现有 app_data；升级须先备份并制定代码迁移方案，不能通过删除卷升级。
- 不要执行 docker compose down -v（会删除数据卷）。备份数据库和应用卷，妥善加密保存，测试恢复后才上线。
- 当前为测试部署配置，尚未验证实际安装和所有依赖；不是生产认证版。产品资料仅为 HTTPS 外链，目标服务器须自行授权，不能将外链误认为受商城权限保护。

## 上线前
关闭安装入口（反向代理拒绝 /install.php），设置受信任 HTTPS 代理及正确域名；确认 private 目录无法通过任何 Web 路由访问。安装完成后不要执行上游自动升级覆盖定制代码。参照 yian-release-checklist.md 完成实测。
