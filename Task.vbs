Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "cmd /c Task.bat", 0, False
Set WshShell = Nothing