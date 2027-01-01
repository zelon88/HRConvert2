<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 8/17/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / APPLICATION INFORMATION ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication.
// /
// / FILE INFORMATION ...
// / v4.5.1.
// / This file contains language specific GUI related text for performing file conversions.
// /
// / HARDWARE REQUIREMENTS ...
// / See the application's README, where its requirements are kept & checked.
// /
// / DEPENDENCY REQUIREMENTS ...
// / The authoritative list of dependencies is Resources/Contract/depends.php & nothing else.
// / Run  php convertCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set a flag to tell that the UI has been displayed.
$LanguageStringsLoaded = TRUE;
// / The version of this language pack for compatibility checking.
// / Compatibility check takes place in convertCore.php, buildGui() function.
$LanguageVersion = 'v4.5.1';
$LanguageVersion = ltrim($LanguageVersion, 'vV');
// / Set the reading direction for text on the page.
$GUIDirection = 'ltr';
// / Set the side of the page to float elements to.
$GUIAlignment = 'left';
// / Which end of a dropdown the arrow sits at, as a percentage across the control.
// / This pack knows its own reading direction & is therefore the right place to decide.
// / A reader finishes at the left of a right to left line, so the arrow belongs there.
// / An arrow pinned to the right edge sits at the START of the box in this language &
// / reads as a stray icon rather than as the thing that opens the list.
$SelectArrowSide = ($GUIAlignment === 'right') ? '4%' : '96%';
// / Define an error message to display for if the core has not been loaded.
$CoreError = 'ERROR!!! HRConvert2-2, 该文件无法处理您的请求！ 请将您的文件提交到convertCore.php！';
// / Check if the core is loaded.
if (!isset($CoreLoaded)) die($CoreError);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Check for required core variables.
if (!isset($Font)) $Font = 'Arial';
if (!isset($ShowFinePrint)) $ShowFinePrint = TRUE;
if (!isset($ApplicationName)) $ApplicationName = 'HRConvert2'; 
if (!isset($ApplicationTitle)) $ApplicationTitle = '转换任何东西！';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI Related Logic.
if (!is_numeric($FileCount)) $FileCount = '未知数量的';
$FCPlural1 = '';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Header Related Variables.
// / 'Click, Tap, or Drop files here to upload.'
$GuiHeaderText1 = '单击、点按或将文件拖放到此处即可上传。';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - UI Selector Bar Related Variables.
// / These strings appear in the selector bar, which is present on both GUI1 & GUI2.
// / 'Language'
$GuiSelectorText1 = '语言';
// / 'Color'
$GuiSelectorText2 = '颜色';
// / 'Interface'
$GuiSelectorText3 = '界面';
// / 'Display language, color and interface options'
$GuiSelectorText4 = '显示语言、颜色和界面选项';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 1 Related Variables.
// / 'Online File Converter, Extractor, Compressor'
$Gui1Text1 = '在线文件转换器、提取器、压缩器';
// / $ApplicationName.' is based off the open-source web-app <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> by <a href=\'https://github.com/zelon88\'>Zelon88</a> that converts files without tracking users across the net or infringing on your intellectual property.'
$Gui1Text2 = $ApplicationName.' 基于 <a href=\'https://github.com/zelon88\'>Zelon88</a> 开发的开源网络应用 <a href=\'https://github.com/zelon88/HRConvert2\'>HRConvert2</a> 转换文件时不会跟踪网络上的用户或侵犯您的知识产权。';
// / 'More Info ...'
$Gui1Text3 = '更多信息 ...';
// / 'Less Info ...'
$Gui1Text4 = '信息较少...';
// / 'All user-supplied data is erased automatically, so you don\'t need to worry about forfeiting your personal information or property while using our services.'
$Gui1Text5 = '所有用户提供的数据都会自动删除，因此您在使用我们的服务时无需担心丢失您的个人信息或财产。';
// / 'Currently '.$ApplicationName.' supports '.$SupportedFormatCount.' different file formats, including documents, spreadsheets, images, media, 3D models, CAD drawings, vector files, archives, disk images, & more.'
$Gui1Text6 = '目前 '.$ApplicationName.' 支持 '.$SupportedFormatCount.' 种不同的文件格式，包括文档、电子表格、图像、媒体、3D 模型、CAD 绘图、矢量文件、档案、磁盘映像等。';
// / 'View Supported Formats ...'
$Gui1Text7 = '查看支持的格式...';
// / 'Hide Supported Formats ...'
$Gui1Text8 = '隐藏支持的格式...';
// / 'Supported Formats'
$Gui1Text9 = '支持的格式';
// / 'Audio Formats'
$Gui1Text10 = '音频格式';
// / 'Supports specific bitrate.'
$Gui1Text11 = '支持特定比特率。';
// / 'Video Formats'
$Gui1Text12 = '视频格式';
// / 'Stream Formats'
$Gui1Text13 = '流格式';
// / 'Document Formats'
$Gui1Text14 = '文档格式';
// / 'Spreadsheet Formats'
$Gui1Text15 = '电子表格格式';
// / 'Presentation Formats'
$Gui1Text16 = '演示格式';
// / 'Archive Formats'
$Gui1Text17 = '存档格式';
// / 'Can convert between archive formats & disk image formats.'
$Gui1Text18 = '可以在选择的存档格式和磁盘映像格式之间进行转换。';
// / 'Image Formats'
$Gui1Text19 = '图像格式';
// / 'Can convert pictures of documents to document formats.'
$Gui1Text20 = '可以将文档图片转换为文档格式。';
// / 'Supports resize & rotate.'
$Gui1Text21 = '支持调整大小和旋转。';
// / '3D Model Formats'
$Gui1Text22 = '3D 模型格式';
// / 'Drawing Formats'
$Gui1Text23 = '绘图格式';
// / 'Can convert drawing files to image formats.'
$Gui1Text24 = '可以将绘图格式转换为图像格式。';
// / 'OCR Support'
$Gui1Text25 = '光学字符识别支持';
// / 'OCR Operations support the following input formats...'
$Gui1Text26 = 'OCR 操作支持以下输入格式...';
// / 'OCR Operations support the following output formats...'
$Gui1Text27 = 'OCR 操作支持以下输出格式...';
// / 'Select files by clicking, tapping, or dropping them into the box below.'
$Gui1Text28 = '通过单击、点击或将文件放入下面的框中来选择文件。';
// / 'Continue ...'
$Gui1Text29 = '继续 ...';
// / 'Can convert stream formats to video formats.'
$Gui1Text30 = '可以将流格式转换为视频格式。';
// / 'Subtitle Formats'
$Gui1Text31 = '字幕格式';
// / 'OpenSCAD Formats'
$Gui1Text32 = 'OpenSCAD 格式';
// / 'Renders OpenSCAD source into 3D model formats.'
$Gui1Text33 = '将 OpenSCAD 源代码转换为三维模型格式。';
// / 'File references inside uploaded sources are removed unless the server allows resolving them.'
$Gui1Text34 = '除非服务器允许解析，否则已上传源文件中的文件引用将被移除。';
// / 'Delete every uploaded file & start a new session?'
// / Shown inside the start over panel on the upload page. That panel is only rendered
// / when the session already holds at least one file, so this is never shown to a first
// / time visitor who has nothing to lose.
$Gui1Text35 = '删除所有已上传的文件并开始新会话？';
// / 'Start Over'
// / Labels the control that opens the panel & the button inside it that confirms.
$Gui1Text36 = '重新开始';
// / 'Refresh'
// / Alternate text for the refresh control on the upload page. That control is a glyph
// / with no text of its own, so this is the only description a screen reader has & the
// / only thing shown when a browser cannot render the glyph.
$Gui1Text37 = '刷新';
// / 'Data Formats'
$Gui1Text38 = '数据格式';
// / 'Email Formats'
$Gui1Text39 = '电子邮件格式';
// / 'Can trace images into vector drawings.'
$Gui1Text40 = '可以将图像描摹为矢量图。';
// / 'Graph Formats'
$Gui1Text41 = '关系图格式';
// / 'Vector Formats'
$Gui1Text42 = '矢量格式';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - 2 Related Variables.
// / 'File Conversion Options'
$Gui2Text1 = '文件转换选项';
// / 'Download'
$Gui2Text5 = '下载';
// / 'Share'
$Gui2Text6 = '分享';
// / 'Close Share Options'
$Gui2Text7 = '关闭股票期权';
// / 'Virus Scan'
$Gui2Text8 = '病毒扫描';
// / 'Close Virus Scan Options'
$Gui2Text9 = '关闭病毒扫描选项';
// / 'Archive'
$Gui2Text10 = '档案';
// / 'Close Archive Options'
$Gui2Text11 = '关闭存档选项';
// / 'OCR'
$Gui2Text12 = '光学字符识别';
// / 'Close OCR Options'
$Gui2Text13 = '关闭 OCR 选项';
// / 'Convert'
$Gui2Text14 = '转变';
// / 'Close Convert Options'
$Gui2Text15 = '关闭转换选项';
// / 'Archive This File'
$Gui2Text16 = '存档此文件';
// / 'Specify Filename: '
$Gui2Text17 = '指定文件名： ';
// / 'Format'
$Gui2Text18 = '格式';
// / 'Share This File'
$Gui2Text23 = '分享此文件';
// / 'Link Status: '
$Gui2Text24 = '链接状态： ';
// / 'Not Generated'
$Gui2Text25 = '未生成';
// / 'Generated'
$Gui2Text26 = '生成';
// / 'Clipboard Status: '
$Gui2Text27 = '剪贴板状态： ';
// / 'Copied'
$Gui2Text28 = '已复制';
// / 'File Link: '
$Gui2Text29 = '文件链接： ';
// / 'You have uploaded '.$FileCount.' valid file'.$FCPlural1.' to '.$ApplicationName.'.'
$Gui2Text30 = '您已上传 '.$FileCount.' 个有效文件至 '.$ApplicationName.'。';
// / 'Your file'.$FCPlural2.' now ready to convert using the options below.'
$Gui2Text31 = '您的文件现在可以使用以下选项进行转换。';
// / 'Generate Link & Copy to Clipboard'
$Gui2Text32 = '生成链接并复制到剪贴板';
// / 'Generate Link'
$Gui2Text33 = '生成链接';
// / 'Scan This File For Viruses'
$Gui2Text34 = '扫描此文件是否有病毒';
// / 'Scan File With ScanCore'
$Gui2Text35 = '使用 ScanCore 扫描文件';
// / 'Scan File With ClamAV'
$Gui2Text36 = '使用 ClamAV 扫描文件';
// / 'Scan File With ScanCore & ClamAV'
$Gui2Text37 = '使用 ScanCore 和 ClamAV 扫描文件';
// / 'Perform Optical Character Recognition On This File'
$Gui2Text38 = '对此文件执行光学字符识别';
// / 'Method'
$Gui2Text39 = '方法';
// / 'Simple'
$Gui2Text40 = '简单的';
// / 'Advanced'
$Gui2Text41 = '先进的';
// / 'Convert This Archive'
$Gui2Text42 = '转换此存档';
// / 'Convert This Document'
$Gui2Text43 = '转换此文档';
// / 'Convert This Spreadsheet'
$Gui2Text44 = '转换此电子表格';
// / 'Convert This Audio'
$Gui2Text45 = '转换此音频';
// / 'Convert This Video'
$Gui2Text46 = '转换该视频';
// / 'Convert This Stream'
$Gui2Text47 = '转换此流';
// / 'Convert This 3D Model'
$Gui2Text48 = '转换此 3D 模型';
// / 'Convert This Technical Drawing Or Vector File'
$Gui2Text49 = '转换此技术绘图或矢量文件';
// / 'Convert This Image'
$Gui2Text50 = '转换此图像';
// / 'Archive File'
$Gui2Text51 = '存档文件';
// / 'Convert Into Document'
$Gui2Text52 = '转换为文档';
// / 'Archive Files'
$Gui2Text53 = '存档文件';
// / 'Convert Document'
$Gui2Text54 = '转换文档';
// / 'Convert Spreadsheet'
$Gui2Text55 = '转换电子表格';
// / 'Convert Presentation'
$Gui2Text56 = '转换演示文稿';
// / 'Convert Audio'
$Gui2Text57 = '转换音频';
// / 'Convert Video'
$Gui2Text58 = '转换视频';
// / 'Convert Stream'
$Gui2Text59 = '转换流';
// / 'Convert Model'
$Gui2Text60 = '转换型号';
// / 'Convert Drawing'
$Gui2Text61 = '转换绘图';
// / 'Convert Image'
$Gui2Text62 = '转换图像';
// / 'Width & Height'
$Gui2Text64 = '宽度和高度： ';
// / 'Rotate: '
$Gui2Text65 = '旋转： ';
// / 'Bitrate: '
$Gui2Text66 = '比特率： ';
// / 'Delete'
$Gui2Text67 = '删除';
// / 'Close Delete Options'
$Gui2Text68 = '关闭删除选项';
// / 'Delete This File'
$Gui2Text69 = '删除该文件';
// / 'Confirm Delete'
$Gui2Text70 = '确认删除';
// / 'Cannot convert this file! Try changing the name.'
$Gui2Text71 = '无法转换此文件！ 尝试更改名称。';
// / 'Cannot perform a virus scan on this file!'
$Gui2Text72 = '无法对此文件执行病毒扫描！';
// / 'File Link Copied to Clipboard!'
$Gui2Text73 = '文件链接已复制到剪贴板！';
// / 'Operation Failed!'
$Gui2Text74 = '手术失败！';
// / 'Convert These Subtitles'
$Gui2Text75 = '转换这些字幕';
// / 'Convert Subtitles'
$Gui2Text76 = '转换字幕';
// / 'Convert This Presentation'
$Gui2Text77 = '转换此演示文稿';
// / 'Convert This XPS File'
$Gui2Text78 = '转换此 XPS 文件';
// / 'Render This OpenSCAD Model'
$Gui2Text79 = '渲染此 OpenSCAD 模型';
// / 'Render Model'
$Gui2Text80 = '渲染模型';
// / 'Convert This E-Book'
$Gui2Text81 = '转换此电子书';
// / 'Convert E-Book'
$Gui2Text82 = '转换电子书';
// / 'Playlist source URL, only needed if the playlist uses relative paths'
$Gui2Text83 = '播放列表来源网址，仅当列表使用相对路径时需要';
// / 'Download A File From A URL'
$Gui2Text84 = '从网址下载文件';
// / 'Fetch'
$Gui2Text85 = '获取';
// / 'Identify'
$Gui2Text86 = '识别';
// / 'Close Identify Options'
$Gui2Text87 = '关闭识别选项';
// / 'Identify This File'
$Gui2Text88 = '识别此文件';
// / 'Size: '
$Gui2Text89 = '大小：';
// / 'Modified: '
$Gui2Text90 = '修改时间：';
// / 'Type: '
$Gui2Text91 = '类型：';
// / 'MIME Type: '
$Gui2Text92 = 'MIME 类型：';
// / 'Character Set: '
$Gui2Text93 = '字符集：';
// / 'Extension Matches Content: '
$Gui2Text94 = '扩展名与内容一致：';
// / 'Details: '
$Gui2Text95 = '详细信息：';
// / 'Notes: '
$Gui2Text96 = '备注：';
// / 'Save report as file'
$Gui2Text97 = '将报告另存为文件';
// / 'Yes'
$Gui2Text100 = '是';
// / 'No'
$Gui2Text101 = '否';
// / 'Unknown'
$Gui2Text102 = '未知';
// / 'Cannot identify this file!'
$Gui2Text103 = '无法识别此文件！';
// / 'Sort By: '
$Gui2Text104 = '排序方式：';
// / 'Name'
$Gui2Text105 = '名称';
// / 'Size'
$Gui2Text106 = '大小';
// / 'Date'
$Gui2Text107 = '日期';
// / 'Type'
$Gui2Text108 = '类型';
// / The words in braces, such as {fit} & {count}, are filled in by the page. Each translation keeps every one of them.
// / 'Select'
$Gui2Text109 = '选择';
// / 'Select All'
$Gui2Text110 = '全选';
// / 'Select None'
$Gui2Text111 = '全不选';
// / 'Select By Type'
$Gui2Text112 = '按类型选择';
// / 'Selected: '
$Gui2Text113 = '已选择：';
// / 'Documents'
$Gui2Text114 = '文档';
// / 'Spreadsheets'
$Gui2Text115 = '电子表格';
// / 'Presentations'
$Gui2Text116 = '演示文稿';
// / 'Images'
$Gui2Text117 = '图像';
// / 'Audio'
$Gui2Text118 = '音频';
// / 'Video'
$Gui2Text119 = '视频';
// / 'Archives'
$Gui2Text120 = '压缩包';
// / 'E-Books'
$Gui2Text121 = '电子书';
// / '3D Models'
$Gui2Text122 = '3D 模型';
// / 'Drawings'
$Gui2Text123 = '图纸';
// / 'Vector Images'
$Gui2Text124 = '矢量图像';
// / 'Subtitles'
$Gui2Text125 = '字幕';
// / 'OpenSCAD Files'
$Gui2Text126 = 'OpenSCAD 文件';
// / 'Streams'
$Gui2Text127 = '流媒体';
// / 'Workflows'
$Gui2Text128 = '工作流';
// / 'Selected Files'
$Gui2Text129 = '已选择的文件';
// / 'Select files in the list below.'
$Gui2Text130 = '请在下方列表中选择文件。';
// / 'Select By Name: '
$Gui2Text131 = '按名称选择：';
// / 'Use * and ? as wildcards, or write a regular expression between slashes.'
$Gui2Text132 = '可使用 * 和 ? 作为通配符，或在两个斜杠之间输入正则表达式。';
// / 'Workflow'
$Gui2Text133 = '工作流';
// / 'Choose a workflow'
$Gui2Text134 = '选择工作流';
// / 'Run'
$Gui2Text135 = '运行';
// / 'Stop'
$Gui2Text136 = '停止';
// / 'Selected files that can be used: {fit} of {count}.'
$Gui2Text137 = '可使用的已选文件：{count} 个中的 {fit} 个。';
// / 'Step {step} of {steps}: {operation}'
$Gui2Text138 = '第 {step}/{steps} 步：{operation}';
// / 'File {done} of {total}'
$Gui2Text139 = '文件 {done}/{total}';
// / 'Waiting for the server.'
$Gui2Text140 = '正在等待服务器。';
// / 'Starting.'
$Gui2Text141 = '正在启动。';
// / 'Finished.'
$Gui2Text142 = '已完成。';
// / 'Stopping.'
$Gui2Text143 = '正在停止。';
// / 'Stopped.'
$Gui2Text144 = '已停止。';
// / 'Files made: '
$Gui2Text145 = '已生成的文件：';
// / 'Workflows are not available on this server.'
$Gui2Text146 = '此服务器上不提供工作流。';
// / 'No workflows are installed on this server.'
$Gui2Text147 = '此服务器上未安装任何工作流。';
// / 'That workflow is no longer available.'
$Gui2Text148 = '该工作流已不再可用。';
// / 'None of the selected files can be used by this workflow.'
$Gui2Text149 = '此工作流无法使用所选的任何文件。';
// / 'Too many files are selected for one workflow.'
$Gui2Text150 = '为一个工作流选择的文件过多。';
// / 'The server is busy. Try again in a few minutes.'
$Gui2Text151 = '服务器繁忙。请几分钟后重试。';
// / 'A workflow is already running in this session.'
$Gui2Text152 = '此会话中已有工作流正在运行。';
// / 'The workflow could not be started.'
$Gui2Text153 = '无法启动工作流。';
// / 'A step of the workflow failed.'
$Gui2Text154 = '工作流的某个步骤失败。';
// / 'A virus was found, so the workflow stopped.'
$Gui2Text155 = '发现病毒，因此工作流已停止。';
// / 'The workflow ran out of time.'
$Gui2Text156 = '工作流已超时。';
// / 'The workflow made too many files.'
$Gui2Text157 = '工作流生成的文件过多。';
// / 'The server was too busy to finish the workflow.'
$Gui2Text158 = '服务器过于繁忙，无法完成工作流。';
// / 'An operation this workflow needs is not available.'
$Gui2Text159 = '此工作流所需的某项操作不可用。';
// / 'The workflow stopped unexpectedly.'
$Gui2Text160 = '工作流意外停止。';
// / The words in braces, such as {step} & {kind}, are filled in by the page. Each translation keeps every one of them.
// / 'Available Pipelines'
$Gui2Text161 = '可用管道';
// / 'Select a pipeline above...'
$Gui2Text162 = '请在上方选择一个管道...';
// / 'Select Pipeline...'
$Gui2Text163 = '选择管道...';
// / 'Select Files...'
$Gui2Text164 = '选择文件...';
// / 'Add a step'
$Gui2Text165 = '添加步骤';
// / 'Options'
$Gui2Text166 = '选项';
// / 'Back'
$Gui2Text167 = '返回';
// / 'Take: '
$Gui2Text168 = '取用：';
// / 'the selected files'
$Gui2Text169 = '已选择的文件';
// / 'the files step {step} made'
$Gui2Text170 = '步骤 {step} 生成的文件';
// / 'each file on its own'
$Gui2Text171 = '逐个处理每个文件';
// / 'all files together'
$Gui2Text172 = '一起处理所有文件';
// / 'Only these kinds: '
$Gui2Text173 = '仅这些类型：';
// / 'Only these extensions: '
$Gui2Text174 = '仅这些扩展名：';
// / 'Smallest size: '
$Gui2Text175 = '最小大小：';
// / 'Largest size: '
$Gui2Text176 = '最大大小：';
// / 'In the order they arrive'
$Gui2Text177 = '按到达顺序';
// / 'all files'
$Gui2Text178 = '所有文件';
// / 'all {kind}'
$Gui2Text179 = '所有{kind}';
// / 'Width: '
$Gui2Text180 = '宽度：';
// / 'Height: '
$Gui2Text181 = '高度：';
// / 'My workflow'
$Gui2Text182 = '我的工作流';
// / 'New'
$Gui2Text183 = '新建';
// / 'Import'
$Gui2Text184 = '导入';
// / 'Export'
$Gui2Text185 = '导出';
// / 'This workflow is not one this server can run.'
$Gui2Text186 = '此服务器无法运行此工作流。';
// / 'The file could not be read.'
$Gui2Text187 = '无法读取该文件。';
// / 'The workflow builder is not available on this server.'
$Gui2Text188 = '此服务器上不提供工作流生成器。';
// / 'Status'
$Gui2Text189 = '状态';
// / 'A workflow is running.'
$Gui2Text190 = '有工作流正在运行。';
// / 'No workflow is running.'
$Gui2Text191 = '没有正在运行的工作流。';
// / 'Extract'
$Gui2Text192 = '解压';
// / 'Close Extract Options'
$Gui2Text193 = '关闭解压选项';
// / 'Extract This Archive'
$Gui2Text194 = '解压此存档';
// / 'Every file it holds is added to your files, under its own name or the next free one.'
$Gui2Text195 = '其中的每个文件都会以原名或下一个可用名称加入您的文件。';
// / 'Extract Files'
$Gui2Text196 = '解压文件';
// / 'to {format}'
$Gui2Text197 = '转为 {format}';
// / 'This workflow deletes files. A deleted file cannot be brought back.'
$Gui2Text198 = '此工作流会删除文件。删除的文件无法恢复。';
// / 'Delete & Run'
$Gui2Text199 = '删除并运行';
// / 'Cancel'
$Gui2Text200 = '取消';
// / 'Rename'
$Gui2Text201 = '重命名';
// / 'Close Rename Options'
$Gui2Text202 = '关闭重命名选项';
// / 'Rename This File'
$Gui2Text203 = '重命名此文件';
// / 'New Name'
$Gui2Text204 = '新名称';
// / 'Use {name} for the name it has, {n} for its place among the selected files & {date} for today. Its extension is kept.'
$Gui2Text205 = '用 {name} 表示现有名称，{n} 表示它在所选文件中的位置，{date} 表示今天的日期。扩展名保持不变。';
// / 'Strip Metadata'
$Gui2Text206 = '清除元数据';
// / 'Close Strip Metadata Options'
$Gui2Text207 = '关闭元数据选项';
// / 'Strip The Metadata From This File'
$Gui2Text208 = '清除此文件的元数据';
// / 'A copy is made beside it without its authors, places, dates & the software that made it. What it shows is left as it was.'
$Gui2Text209 = '在旁边生成一份副本，去掉作者、地点、日期和创建它的软件。显示的内容保持不变。';
// / 'Merge PDFs'
$Gui2Text210 = '合并 PDF';
// / 'Split PDF'
$Gui2Text211 = '拆分 PDF';
// / 'Merge Or Split'
$Gui2Text212 = '合并或拆分';
// / 'Close Merge & Split Options'
$Gui2Text213 = '关闭合并与拆分选项';
// / 'Merge The Selected PDFs Into One'
$Gui2Text214 = '将所选 PDF 合并为一个';
// / 'Their pages follow one another in the order the PDFs were selected.'
$Gui2Text215 = '各页按选择 PDF 的顺序依次排列。';
// / 'Select two or more PDFs to merge them.'
$Gui2Text216 = '请选择两个或更多 PDF 进行合并。';
// / 'Make A PDF Of Each Page'
$Gui2Text217 = '每页生成一个 PDF';
// / 'Every selected file is deleted with it: {count} files.'
$Gui2Text218 = '所有已选择的文件都会一并删除：{count} 个。';
// / 'Every selected file is renamed with it: {count} files.'
$Gui2Text219 = '所有已选择的文件都会一并重命名：{count} 个。';
// / 'Library'
$Gui2Text220 = '库';
// / 'from Selected Files'
$Gui2Text221 = '来自已选择的文件';
// / 'from Step {step}'
$Gui2Text222 = '来自步骤 {step}';
// / 'Preview'
$Gui2Text223 = '预览';
// / 'If the workflow ran now, each step would take:'
$Gui2Text224 = '如果现在运行工作流，每个步骤将取用：';
// / 'Left out: '
$Gui2Text225 = '已排除：';
// / 'No files.'
$Gui2Text226 = '没有文件。';
// / 'every file in the list when it runs'
$Gui2Text227 = '该步骤运行时列表中的所有文件';
// / 'This workflow deletes these files. A deleted file cannot be brought back.'
$Gui2Text228 = '此工作流会删除以下文件。删除的文件无法恢复。';
// / 'A step had errors, so the workflow stopped before the step that deletes files.'
$Gui2Text229 = '某个步骤出现错误，因此工作流在删除文件的步骤之前停止。';
// / 'Install for all users'
$Gui2Text230 = '为所有用户安装';
// / 'Description, shown to every user'
$Gui2Text231 = '说明，向每位用户显示';
// / 'Descriptions in other languages'
$Gui2Text232 = '其他语言的说明';
// / 'Stage for root to install'
$Gui2Text233 = '准备好由 root 安装';
// / 'Staged. Run this on the server as root to install it for every user:'
$Gui2Text234 = '已准备。要为所有用户安装，请在服务器上以 root 身份运行：';
// / 'It takes the place of {name} for every user.'
$Gui2Text235 = '它将为所有用户替换 {name}。';
// / 'The workflow could not be staged.'
$Gui2Text236 = '无法准备此工作流。';
// / 'A description is longer than 500 characters, or holds a character that cannot be shown.'
$Gui2Text237 = '某条说明超过 500 个字符，或包含无法显示的字符。';
// / 'Passed on unchanged: '
$Gui2Text238 = '原样传递：';
// / 'Suspicious, but not confirmed infected: '
$Gui2Text239 = '可疑，但未确认感染：';
// / 'Not scanned in full: '
$Gui2Text240 = '未能完整扫描：';
// / 'Convert This Data File'
$Gui2Text241 = '转换此数据文件';
// / 'Convert Data File'
$Gui2Text242 = '转换数据文件';
// / 'Convert This LaTeX Document'
$Gui2Text243 = '转换此 LaTeX 文档';
// / 'Trace This Image Into A Vector Drawing'
$Gui2Text244 = '将此图像描摹为矢量图';
// / 'Trace Image'
$Gui2Text245 = '描摹图像';
// / 'Convert This Email'
$Gui2Text246 = '转换此电子邮件';
// / 'Convert Email'
$Gui2Text247 = '转换电子邮件';
// / 'Convert This Markup Document'
$Gui2Text248 = '转换此标记文档';
// / 'Data Files'
$Gui2Text249 = '数据文件';
// / 'LaTeX Documents'
$Gui2Text250 = 'LaTeX 文档';
// / 'Emails'
$Gui2Text251 = '电子邮件';
// / 'Markup Documents'
$Gui2Text252 = '标记文档';
// / 'Convert This Graph'
$Gui2Text253 = '转换此关系图';
// / 'Convert Graph'
$Gui2Text254 = '转换关系图';
// / 'Graphs'
$Gui2Text255 = '关系图';
// / 'Preview'
$Gui2Text256 = '预览';
// / 'Close Preview Options'
$Gui2Text257 = '关闭预览选项';
// / 'Draw A Picture Of This Model'
$Gui2Text258 = '绘制此模型的图片';
// / 'A picture of it is drawn beside it, from above & to one side. Workbench is quick & plain, & Cycles is lit & shaded, & slower.'
$Gui2Text259 = '在旁边绘制一张从斜上方看的图片。Workbench 快速而简洁，Cycles 有光照和阴影，但更慢。';
// / 'Renderer'
$Gui2Text260 = '渲染器';
// / {lack} is filled in with $Gui2Text263, the words for what a file may lack, from v4.4.9.
// / '{file} was converted a second way, because the first failed. It may lack {lack}.'
$Gui2Text261 = '由于第一种方式失败，{file} 已改用第二种方式转换。它可能缺少{lack}。';
// / '{file} was converted a second way, because the first failed. It may differ from what the first way makes.'
$Gui2Text262 = '由于第一种方式失败，{file} 已改用第二种方式转换。它可能与第一种方式生成的结果不同。';
// / 'the model's animation'
$Gui2Text263 = '模型的动画';
// / Why a file was refused, or was not kept whole, from v4.5.0. {file} is its name, & {limit} the most pictures or pages one conversion takes.
// / '{file} is infected, so it was not converted.'
$Gui2Text264 = '{file} 已感染病毒，因此未转换。';
// / '{file} holds more pictures or pages than one conversion takes. The most is {limit}.'
$Gui2Text265 = '{file} 包含的图片或页面超过一次转换可接受的数量。最多为 {limit}。';
// / '{file} takes more memory than this server allows for one picture, so it was not converted.'
$Gui2Text266 = '{file} 需要的内存超过此服务器为一张图片允许的上限，因此未转换。';
// / '{file} is larger than this server fetches, so only the first part of it was kept.'
$Gui2Text267 = '{file} 超过此服务器可抓取的大小，因此只保留了开头部分。';
// / '{file} is no longer here or could not be used, so it was left out.'
$Gui2Text268 = '{file} 已不在此处或无法使用，因此已跳过。';
// / What a step takes from an earlier one that passes its files on, as a scan does, & the words before the files a workflow ended over, from v4.5.1.
// / 'the files step {step} passed on'
$Gui2Text269 = '步骤 {step} 传递的文件';
// / 'Infected: '
$Gui2Text270 = '已感染病毒：';
// / What a page says where this server could build no sandbox, from v4.5.1, in a container & anywhere else. {errors} is the number of each error its log has for it.
// / README.md, Bubblewrap & what is in braces stay as they are.
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must start the container as README.md says. Error {errors}.'
$Gui2Text271 = '此服务器无法创建其工具运行所需的沙盒，因此拒绝了此请求。管理员必须按照 README.md 的说明启动容器。错误 {errors}。';
// / 'This server could not build the sandbox its tools run in, so this was refused. Its administrator must install or repair Bubblewrap as README.md says. Error {errors}.'
$Gui2Text272 = '此服务器无法创建其工具运行所需的沙盒，因此拒绝了此请求。管理员必须按照 README.md 的说明安装或修复 Bubblewrap。错误 {errors}。';
// / The words before the files no scanner gave an answer on, which a workflow went on without, from v4.5.1.
// / 'Not scanned, so not passed on: '
$Gui2Text273 = '未扫描，因此未传递：';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - HRC2-Functions.js Related Variables.
// / These strings are used by the client side javascript library.
// / That file is static javascript & cannot read a PHP variable, so every string it needs
// / is passed to it as an argument by the PHP that calls it.
// / 'Your browser does not support copying to the clipboard!'
$GuiFunctionsText1 = '您的浏览器不支持复制到剪贴板！';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Footer Related Variables.
// / 'Check out our <a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Terms of Service</a> and <a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>Privacy Policy'
$GuiFooterText1 = '查看我们的<a href=\''.$TOSURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>服务条款</a>和<a href=\''.$PPURL.'\' target=\'_blank\' rel=\'noopener noreferrer\'>隐私政策';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Set GUI - Sign In Related Variables.
// / These strings are drawn by engineGui.php, the sign in page the Engine names, & by the sign in bar in the footer.
// / A sentence that names a number is written so it reads correctly for any count, so no plural helper is needed.
// / 'Sign in'
$GuiAuthText1 = '登录';
// / 'Sign out'
$GuiAuthText2 = '退出登录';
// / 'Create an account'
$GuiAuthText3 = '创建账户';
// / 'Username'
$GuiAuthText4 = '用户名';
// / 'Password'
$GuiAuthText5 = '密码';
// / 'Email address'
$GuiAuthText6 = '电子邮件地址';
// / 'Code'
$GuiAuthText7 = '验证码';
// / 'New password'
$GuiAuthText8 = '新密码';
// / 'Confirm your account'
$GuiAuthText9 = '确认您的账户';
// / 'Recover your account'
$GuiAuthText10 = '找回您的账户';
// / 'Choose a new password'
$GuiAuthText11 = '设置新密码';
// / 'Send the code again'
$GuiAuthText12 = '重新发送验证码';
// / 'Forgot your password?'
$GuiAuthText13 = '忘记密码？';
// / 'Have a code?'
$GuiAuthText14 = '已有验证码？';
// / 'Back to sign in'
$GuiAuthText15 = '返回登录';
// / 'Continue without signing in'
$GuiAuthText16 = '不登录继续';
// / 'Signed in as'
$GuiAuthText17 = '当前登录：';
// / 'Signing in is unavailable on this server right now.'
$GuiAuthText18 = '此服务器目前无法登录。';
// / 'Confirm'
$GuiAuthText19 = '确认';
// / 'Send a code'
$GuiAuthText20 = '发送验证码';
// / 'Change password'
$GuiAuthText21 = '修改密码';
// / 'The username or password is incorrect.'
$GuiAuthText22 = '用户名或密码不正确。';
// / 'Too many attempts. Please wait a few minutes and try again.'
$GuiAuthText23 = '尝试次数过多。请稍等几分钟后再试。';
// / 'Confirm your account with the code we emailed you first.'
$GuiAuthText24 = '请先用我们发送到您邮箱的验证码确认账户。';
// / 'This account cannot sign in. Contact the administrator.'
$GuiAuthText25 = '此账户无法登录。请联系管理员。';
// / 'New accounts cannot be created here. Contact the administrator.'
$GuiAuthText26 = '此处无法创建新账户。请联系管理员。';
// / 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.'
$GuiAuthText27 = '用户名由3到64个字母、数字、点、连字符或下划线组成，并以字母或数字开头。';
// / 'That username is taken. Choose another.'
$GuiAuthText28 = '该用户名已被使用。请另选一个。';
// / 'That email address cannot be used.'
$GuiAuthText29 = '无法使用该电子邮件地址。';
// / 'Passwords must have at least this many characters:'
$GuiAuthText30 = '密码的最少字符数：';
// / 'Your account was created. We emailed you a code to confirm it.'
$GuiAuthText31 = '您的账户已创建。我们已向您的邮箱发送了确认验证码。';
// / 'Your account was created, but this server could not email your code. Contact the administrator.'
$GuiAuthText32 = '您的账户已创建，但此服务器无法向您发送验证码。请联系管理员。';
// / 'Your account was created. You can sign in now.'
$GuiAuthText33 = '您的账户已创建。现在可以登录了。';
// / 'That code is not right.'
$GuiAuthText34 = '验证码不正确。';
// / 'That code can no longer be used. Ask for a new one.'
$GuiAuthText35 = '该验证码已无法使用。请重新获取。';
// / 'Your account is confirmed. You can sign in now.'
$GuiAuthText36 = '您的账户已确认。现在可以登录了。';
// / 'If that account is waiting to be confirmed, a new code is on its way.'
$GuiAuthText37 = '如果该账户正在等待确认，新的验证码正在发送中。';
// / 'If that account exists, a code is on its way to its email address.'
$GuiAuthText38 = '如果该账户存在，验证码正在发送到其电子邮件地址。';
// / 'Your password was changed. You can sign in now.'
$GuiAuthText39 = '您的密码已修改。现在可以登录了。';
// / 'You have been signed out.'
$GuiAuthText40 = '您已退出登录。';
// / 'You were signed out, because your sign in was used somewhere else.'
$GuiAuthText41 = '由于您的登录在其他地方被使用，您已被退出登录。';
// / 'The server did not answer. Please try again.'
$GuiAuthText42 = '服务器没有响应。请重试。';
// / 'Recovering an account is unavailable on this server.'
$GuiAuthText43 = '此服务器不支持找回账户。';
// / 'Delete my files'
$GuiAuthText44 = '删除我的文件';
// / 'Never'
$GuiAuthText45 = '从不';
// / 'After 1 hour'
$GuiAuthText46 = '1 小时后';
// / 'After 1 day'
$GuiAuthText47 = '1 天后';
// / 'After 1 week'
$GuiAuthText48 = '1 周后';
// / 'After 30 days'
$GuiAuthText49 = '30 天后';
// / 'Save'
$GuiAuthText50 = '保存';
// / 'A file is deleted once it has gone unchanged for that long.'
$GuiAuthText51 = '文件在这么长时间内未被更改后即被删除。';
// / 'Saved.'
$GuiAuthText52 = '已保存。';
// / 'It could not be saved.'
$GuiAuthText53 = '无法保存。';
// / -----------------------------------------------------------------------------------