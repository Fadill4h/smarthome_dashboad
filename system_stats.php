<?php
header('Content-Type: application/json');

function getSystemStats() {
    $stats = [];
    
    // CPU Usage
    try {
        $cpuLoad = shell_exec('wmic cpu get loadpercentage /value');
        preg_match('/LoadPercentage=(\d+)/', $cpuLoad, $matches);
        $stats['cpu_usage'] = isset($matches[1]) ? intval($matches[1]) : 0;
    } catch (Exception $e) {
        $stats['cpu_usage'] = 0;
    }
    
    // RAM Usage
    try {
        $memTotal = shell_exec('wmic ComputerSystem get TotalPhysicalMemory /value');
        $memFree = shell_exec('wmic OS get FreePhysicalMemory /value');
        
        preg_match('/TotalPhysicalMemory=(\d+)/', $memTotal, $totalMatches);
        preg_match('/FreePhysicalMemory=(\d+)/', $memFree, $freeMatches);
        
        if (isset($totalMatches[1]) && isset($freeMatches[1])) {
            $totalBytes = intval($totalMatches[1]);
            $freeKB = intval($freeMatches[1]);
            $freeBytes = $freeKB * 1024;
            $usedBytes = $totalBytes - $freeBytes;
            
            $stats['ram_used_gb'] = round($usedBytes / (1024 * 1024 * 1024), 2);
            $stats['ram_total_gb'] = round($totalBytes / (1024 * 1024 * 1024), 2);
            $stats['ram_usage'] = round(($usedBytes / $totalBytes) * 100, 1);
        } else {
            $stats['ram_used_gb'] = 0;
            $stats['ram_total_gb'] = 0;
            $stats['ram_usage'] = 0;
        }
    } catch (Exception $e) {
        $stats['ram_used_gb'] = 0;
        $stats['ram_total_gb'] = 0;
        $stats['ram_usage'] = 0;
    }
    
    // GPU Usage (AMD - multiple methods)
    $stats['gpu_usage'] = null;
    
    // Method 1: Try WMI VideoController Load (works on some AMD systems)
    try {
        $gpuLoad = shell_exec('wmic path win32_VideoController get CurrentRefreshRate,VideoProcessor /format:value 2>nul');
        // This method is limited, try performance counter instead
    } catch (Exception $e) {
        // Continue to next method
    }
    
    // Method 2: PowerShell GPU performance counter (Windows 10/11)
    if ($stats['gpu_usage'] === null) {
        try {
            $gpuUsage = shell_exec('powershell -Command "$usage = Get-Counter -Counter \'\GPU Engine(*engtype_3D)\% Utilization\' -ErrorAction SilentlyContinue; if($usage) { ($usage.CounterSamples | Measure-Object -Property CookedValue -Sum).Sum } else { \'null\' }" 2>nul');
            $gpuUsage = trim($gpuUsage);
            if ($gpuUsage && $gpuUsage !== 'null' && is_numeric($gpuUsage)) {
                $stats['gpu_usage'] = round(floatval($gpuUsage), 1);
            }
        } catch (Exception $e) {
            // Continue
        }
    }
    
    // Method 3: Try task manager data via PowerShell
    if ($stats['gpu_usage'] === null) {
        try {
            $gpuUsage = shell_exec('powershell -Command "$gpu = Get-Counter -Counter \'\GPU Engine(*)\% Utilization\' -ErrorAction SilentlyContinue; if($gpu) { [math]::Round(($gpu.CounterSamples.CookedValue | Measure-Object -Sum).Sum, 1) }" 2>nul');
            $gpuUsage = trim($gpuUsage);
            if ($gpuUsage && is_numeric($gpuUsage)) {
                $stats['gpu_usage'] = floatval($gpuUsage);
            }
        } catch (Exception $e) {
            // GPU usage remains null
        }
    }
    
    // GPU Temperature (AMD - multiple methods)
    $stats['gpu_temp'] = null;
    
    // Method 1: Try AMD ADL/OverdriveN via PowerShell
    try {
        $gpuTemp = shell_exec('powershell -Command "$temp = Get-WmiObject -Namespace root\\OpenHardwareMonitor -Class Sensor -ErrorAction SilentlyContinue | Where-Object {$_.SensorType -eq \'Temperature\' -and $_.Name -like \'*GPU*\'} | Select-Object -First 1 -ExpandProperty Value; if($temp) { $temp } else { \'null\' }" 2>nul');
        $gpuTemp = trim($gpuTemp);
        if ($gpuTemp && $gpuTemp !== 'null' && is_numeric($gpuTemp)) {
            $stats['gpu_temp'] = round(floatval($gpuTemp), 1);
        }
    } catch (Exception $e) {
        // Continue
    }
    
    // Method 2: Try WMI thermal zone
    if ($stats['gpu_temp'] === null) {
        try {
            $gpuTemp = shell_exec('powershell -Command "$temp = Get-WmiObject -Namespace root/wmi -Class MSAcpi_ThermalZoneTemperature -ErrorAction SilentlyContinue | Where-Object {$_.InstanceName -match \'GPU|VGA|DISPLAY\'} | Select-Object -First 1 -ExpandProperty CurrentTemperature; if($temp) { [math]::Round(($temp / 10) - 273.15, 1) } else { \'null\' }" 2>nul');
            $gpuTemp = trim($gpuTemp);
            if ($gpuTemp && $gpuTemp !== 'null' && is_numeric($gpuTemp)) {
                $stats['gpu_temp'] = floatval($gpuTemp);
            }
        } catch (Exception $e) {
            // GPU temp remains null
        }
    }
    
    // CPU Temperature (WMI - may not work on all systems)
    try {
        $cpuTemp = shell_exec('powershell -Command "(Get-WmiObject -Namespace root/wmi -Class MSAcpi_ThermalZoneTemperature -ErrorAction SilentlyContinue | Select-Object -First 1).CurrentTemperature"');
        if ($cpuTemp) {
            $tempKelvin = floatval(trim($cpuTemp)) / 10;
            $stats['cpu_temp'] = round($tempKelvin - 273.15, 1);
        } else {
            $stats['cpu_temp'] = null;
        }
    } catch (Exception $e) {
        $stats['cpu_temp'] = null;
    }
    
    // System Uptime
    try {
        $uptime = shell_exec('wmic os get lastbootuptime /value');
        preg_match('/LastBootUpTime=(\d{14})/', $uptime, $matches);
        
        if (isset($matches[1])) {
            $bootTime = DateTime::createFromFormat('YmdHis', substr($matches[1], 0, 14));
            $now = new DateTime();
            $diff = $now->diff($bootTime);
            
            $days = $diff->d;
            $hours = $diff->h;
            $minutes = $diff->i;
            
            if ($days > 0) {
                $stats['uptime'] = "{$days}d {$hours}h {$minutes}m";
            } elseif ($hours > 0) {
                $stats['uptime'] = "{$hours}h {$minutes}m";
            } else {
                $stats['uptime'] = "{$minutes}m";
            }
        } else {
            $stats['uptime'] = 'N/A';
        }
    } catch (Exception $e) {
        $stats['uptime'] = 'N/A';
    }
    
    return $stats;
}

echo json_encode(getSystemStats());
