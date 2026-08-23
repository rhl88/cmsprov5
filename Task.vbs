Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "cmd /c E:\wwwroot\cmspro\code\Task.bat", 0, False
Set WshShell = Nothing