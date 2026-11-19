---
name: frontend-development
description: Design, build, review, or deliver frontend interfaces in an RCMaker project. Technology-neutral guidance for admin panels, sites, forms, tables, responsive layouts, API integration, and static deployment; preserve the selected or existing UI stack.
---

# 前端开发

rcmaker 提供 PHP 运行时和应用服务，不指定 Vue、React、Layui、Pear Admin 或其他前端框架。先确认项目已有技术与组件，再根据页面、交互、浏览器支持、团队维护成本及交付方式选择实现。不要仅因用户提出“管理后台”就下载固定模板。

## 开始前

1. 阅读相关页面、已有设计系统、构建脚本、路由与接口，识别应当复用的部分。
2. 明确页面面向的人、最重要的任务、信息密度和操作风险。复杂页面先整理导航、主要操作与状态流，再实现细节。
3. 用户指定技术栈或已有可维护项目时保持一致。没有既有方案时，选一套合理技术并说明原因；不为了换栈而重构现有页面。
4. 改动涉及后端 API 时先读 [rcmaker-development](../rcmaker-development/SKILL.md) 的相关章节和 `.agents/doc/md/reference/api-contracts.md`；前端框架不替代权限校验与数据访问。

## 阅读对应参考

| 工作内容 | 参考 |
| --- | --- |
| 信息架构、布局、表单、表格、移动端与无障碍 | [ui-quality.md](references/ui-quality.md) |
| 前端构建、路由、静态应用、Token 与 API 交互 | [rcmaker-integration.md](references/rcmaker-integration.md) |
| 已使用 Pear Admin/Layui 或明确要求该方案 | [pear-admin-product-ui](../pear-admin-product-ui/SKILL.md) |

## 交付要求

- **可操作：** 明确加载、空数据、错误、无权限、保存中、保存成功和取消状态；危险操作可撤销或明确二次确认。
- **可理解：** 层级、标签和反馈使用业务语言，不堆砌装饰性卡片、无意义动效或泛化占位文案。
- **可适配：** 桌面与窄屏保留核心任务；键盘可访问、焦点可见、文本与背景有足够对比。
- **可维护：** 页面逻辑、共享组件与接口契约各有边界；不凭空假设 `window.RCUI` 或项目不存在的组件库。
- **可验证：** 在真实路由和实际接口上检查主要交互、权限和资源路径；静态构建成功不等于业务闭环。

静态前端可由主 APP 或独立 `type=app` 进程组服务。只有独立容量、端口、重启或安全边界确有需要时才拆组。打包与外置静态文件规则见 [rcmaker-integration.md](references/rcmaker-integration.md)。

项目测试仍遵守 rcmaker 的 PHP-only 规则；浏览器工具可以用于查看真实页面，但不据此新增另一种语言的测试套件。保留项目原有源码、权限和部署拓扑，除非当前任务明确授权更改。
